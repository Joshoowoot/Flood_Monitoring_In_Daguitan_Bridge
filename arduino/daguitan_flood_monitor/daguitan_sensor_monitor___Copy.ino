/*
  DAGUITAN BRIDGE
  IoT Flood Real-Time Monitoring and Early Warning System

  ESP32 Field Monitoring Firmware

  Responsibilities:
  1. Read JSN-SR04T ultrasonic sensor
  2. Calculate distance
  3. Convert distance to water level
  4. Validate consecutive readings
  5. Connect to Wi-Fi
  6. Send validated readings to the monitoring platform
  7. Temporarily queue readings if the server is unavailable

  Backend responsibilities:
  - Store readings
  - Green/Yellow/Red classification
  - Rate of water-level rise
  - Water-level trend
  - ETA to threshold
  - Weather information
  - FCM notifications
  - SMS notifications
  - Warning speaker control
*/


// ======================================================
// LIBRARIES
// ======================================================

#include <WiFi.h>
#include <HTTPClient.h>
#include <esp_system.h>
#include <esp_timer.h>
#include <math.h>

#if __has_include("secrets.h")
#include "secrets.h"
#endif

#ifndef DAGUITAN_WIFI_SSID
#define DAGUITAN_WIFI_SSID ""
#endif
#ifndef DAGUITAN_WIFI_PASSWORD
#define DAGUITAN_WIFI_PASSWORD ""
#endif
#ifndef DAGUITAN_API_KEY
#define DAGUITAN_API_KEY ""
#endif

// ======================================================
// PIN CONFIGURATION
// ======================================================

const int TRIG_PIN = 5;   // ESP32 D5 / GPIO 5
const int ECHO_PIN = 18;  // ESP32 D18 / GPIO 18

/*
  IMPORTANT:
  JSN-SR04T ECHO must NOT be connected directly
  to the ESP32 GPIO if its output is 5V.

  Use the voltage divider:

  JSN ECHO
      |
     1kΩ
      |
      +-------- GPIO 18
      |
     2kΩ
      |
     GND
*/


// ======================================================
// WI-FI CONFIGURATION
// ======================================================

const char* WIFI_SSID     = DAGUITAN_WIFI_SSID;
const char* WIFI_PASSWORD = DAGUITAN_WIFI_PASSWORD;


// ======================================================
// SERVER CONFIGURATION
// ======================================================

// PC running XAMPP / CodeIgniter
const char* PC_IP = "192.168.0.101";

// Must match application/config/monitor.php
const char* API_KEY = DAGUITAN_API_KEY;


// ======================================================
// SERVER ENDPOINT
// ======================================================

String ingestUrl() {

  String url = "http://";
  url += PC_IP;
  url += "/ONE_DULAG_MDRRMO/index.php/api/ingest";

  return url;
}


// ======================================================
// SENSOR CONFIGURATION
// ======================================================

// Validate this riverbank datum against the installed color markings before enabling transmission.
const float REFERENCE_HEIGHT_CM = 400.0;
const bool CALIBRATION_VALIDATED = false;

// Keep these starting thresholds aligned with application/config/monitor.php.
const float ALERT_LEVEL_1_GREEN_CM = 24.12;
const float ALERT_LEVEL_2_YELLOW_CM = 35.26;
const float ALERT_LEVEL_3_RED_CM = 42.50;

const char* warningLabel(float levelCm) {
  if (!isfinite(levelCm) || levelCm < 0) return "Alert level unavailable";
  if (levelCm >= ALERT_LEVEL_3_RED_CM) return "Alert Level 3 - Red Warning";
  if (levelCm >= ALERT_LEVEL_2_YELLOW_CM) return "Alert Level 2 - Yellow Warning";
  if (levelCm >= ALERT_LEVEL_1_GREEN_CM) return "Alert Level 1 - Green Warning";
  return "Below Alert Level 1";
}


// ======================================================
// READING VALIDATION
// ======================================================

// Maximum change considered a normal change.
//
// Larger changes require consecutive confirmation.
const float MAX_CHANGE_CM = 10.0;


// Number of consecutive similar readings required
// to confirm a sudden change.
const int REQUIRED_CONFIRMATIONS = 3;


// Maximum difference allowed between suspicious
// readings for them to be considered similar.
const float CONFIRMATION_TOLERANCE_CM = 2.0;


// ======================================================
// TRANSMISSION CONFIGURATION
// ======================================================

// Sample frequently, but limit routine server writes.
const unsigned long SAMPLE_EVERY_MS = 1000;
const unsigned long POST_EVERY_MS = 5000;
const unsigned long WIFI_CONNECT_TIMEOUT_MS = 20000;


// Retry Wi-Fi connection every 5 seconds.
const unsigned long WIFI_RETRY_MS = 5000;


// ======================================================
// LOCAL QUEUE
// ======================================================

// Maximum number of readings that can be temporarily
// stored in ESP32 memory while the server is unavailable.
const int QUEUE_MAX = 24;


// ======================================================
// QUEUED READING STRUCTURE
// ======================================================

struct QueuedReading {

  float distance;

  float waterLevel;

  uint64_t sampledAtUs;

  char uid[37];
};


// ======================================================
// NETWORK VARIABLES
// ======================================================

WiFiClient wifiClient;

bool wifiStarted = false;
bool wifiWasConnected = false;
unsigned long lastWifiAttemptAt = 0;
unsigned long lastQueuedAt = 0;
unsigned long lastQueueAttemptAt = 0;
bool hasQueuedFirstReading = false;

// Temporary local queue
QueuedReading queue[QUEUE_MAX];

int queueCount = 0;
uint32_t queueOverflowReadings = 0;
bool queueOverflowWarned = false;


// ======================================================
// VALIDATION VARIABLES
// ======================================================

// Latest accepted/validated water level
float previousValidatedLevel = -1.0;


// Temporary suspicious reading
float pendingLevel = -1.0;


// Number of consecutive readings supporting
// the suspicious/pending level
int confirmationCount = 0;


// ======================================================
// SETUP
// ======================================================

void setup() {

  Serial.begin(115200);

  pinMode(TRIG_PIN, OUTPUT);
  pinMode(ECHO_PIN, INPUT);

  // Make sure trigger starts LOW
  digitalWrite(TRIG_PIN, LOW);

  Serial.println();
  Serial.println("========================================");
  Serial.println(" DAGUITAN BRIDGE WATER MONITOR");
  Serial.println(" ESP32 FIELD MONITORING DEVICE");
  Serial.println("========================================");
  Serial.println("System starting...");
  if (WIFI_SSID[0] == '\0' || WIFI_PASSWORD[0] == '\0' || API_KEY[0] == '\0') {
    Serial.println("Provision local secrets.h before connecting this device.");
  }
  if (!CALIBRATION_VALIDATED) {
    Serial.println("Calibration is pending field validation; transmission is disabled.");
  }
  Serial.println();

  connectWifi();
}


// ======================================================
// CONNECT TO WI-FI
// ======================================================

void connectWifi() {

  if (WiFi.status() == WL_CONNECTED) {
    if (!wifiWasConnected) {
      Serial.println("Wi-Fi OK");
      Serial.print("ESP32 IP: ");
      Serial.println(WiFi.localIP());
      Serial.print("Server URL: ");
      Serial.println(ingestUrl());
    }
    wifiWasConnected = true;
    return;
  }

  wifiWasConnected = false;
  unsigned long now = millis();
  if (wifiStarted) {
    unsigned long retryAfter =
      WiFi.status() == WL_IDLE_STATUS
        ? WIFI_CONNECT_TIMEOUT_MS
        : WIFI_RETRY_MS;
    if (now - lastWifiAttemptAt < retryAfter) {
      return;
    }
  }

  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);
  WiFi.setAutoReconnect(true);
  if (wifiStarted) {
    WiFi.reconnect();
  } else {
    WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
    wifiStarted = true;
  }

  lastWifiAttemptAt = now;
  Serial.println("Connecting to Wi-Fi...");
}


// ======================================================
// READ DISTANCE
// ======================================================

float readDistanceCM() {

  // Send trigger pulse

  digitalWrite(TRIG_PIN, LOW);

  delayMicroseconds(2);


  digitalWrite(TRIG_PIN, HIGH);

  delayMicroseconds(10);

  digitalWrite(TRIG_PIN, LOW);


  // Read echo pulse

  unsigned long duration =
    pulseIn(
      ECHO_PIN,
      HIGH,
      30000
    );


  // No echo received

  if (duration == 0) {

    return -1.0;
  }


  // Convert echo duration to distance

  float distance =
    duration * 0.0343 / 2.0;


  return distance;
}


// ======================================================
// CHECK IF TWO LEVELS ARE SIMILAR
// ======================================================

bool isSimilarLevel(
  float level1,
  float level2
) {

  float difference =
    abs(level1 - level2);


  return
    difference <= CONFIRMATION_TOLERANCE_CM;
}


// ======================================================
// PROCESS WATER-LEVEL VALIDATION
// ======================================================

bool processValidation(
  float currentLevel
) {

  // ----------------------------------------------------
  // FIRST READING
  // ----------------------------------------------------

  if (previousValidatedLevel < 0) {

    previousValidatedLevel =
      currentLevel;

    pendingLevel = -1.0;

    confirmationCount = 0;

    return true;
  }


  // ----------------------------------------------------
  // CALCULATE CHANGE FROM LAST ACCEPTED READING
  // ----------------------------------------------------

  float difference =
    abs(
      currentLevel -
      previousValidatedLevel
    );


  // ----------------------------------------------------
  // NORMAL CHANGE
  // ----------------------------------------------------

  if (difference <= MAX_CHANGE_CM) {

    previousValidatedLevel =
      currentLevel;

    pendingLevel = -1.0;

    confirmationCount = 0;

    return true;
  }


  // ----------------------------------------------------
  // SUDDEN CHANGE
  // ----------------------------------------------------

  if (pendingLevel < 0) {

    pendingLevel =
      currentLevel;

    confirmationCount = 1;

    return false;
  }


  // ----------------------------------------------------
  // CHECK SIMILARITY
  // ----------------------------------------------------

  if (
    isSimilarLevel(
      currentLevel,
      pendingLevel
    )
  ) {

    confirmationCount++;
  }

  else {

    pendingLevel =
      currentLevel;

    confirmationCount = 1;

    return false;
  }


  // ----------------------------------------------------
  // CONFIRM SUDDEN CHANGE
  // ----------------------------------------------------

  if (
    confirmationCount >=
    REQUIRED_CONFIRMATIONS
  ) {

    previousValidatedLevel =
      currentLevel;

    pendingLevel = -1.0;

    confirmationCount = 0;

    return true;
  }


  // Still waiting for confirmation

  return false;
}


// ======================================================
// GENERATE RECORD UID
// ======================================================

void makeUid(
  char* dest,
  size_t n
) {
  const uint32_t randomA = esp_random();
  const uint32_t randomB = esp_random();
  const uint32_t randomC = esp_random();
  const uint32_t randomD = esp_random();
  const uint32_t randomE = esp_random();
  const uint32_t randomF = esp_random();
  const uint16_t version = (uint16_t)((randomC & 0x0FFF) | 0x4000);
  const uint16_t variant = (uint16_t)((randomD & 0x3FFF) | 0x8000);
  const uint64_t suffix =
    (((uint64_t)randomE << 16) | (uint64_t)(randomF & 0xFFFF))
    & 0xFFFFFFFFFFFFULL;

  snprintf(
    dest,
    n,
    "%08lX-%04X-%04X-%04X-%012llX",
    (unsigned long)randomA,
    (unsigned int)(randomB & 0xFFFF),
    (unsigned int)version,
    (unsigned int)variant,
    (unsigned long long)suffix
  );
}


// ======================================================
// POST READING TO SERVER
// ======================================================

bool postReading(
  float distanceCm,
  float waterLevelCm,
  const char* uid,
  uint64_t sampledAtUs
) {

  // Make sure Wi-Fi is connected

  if (
    WiFi.status() != WL_CONNECTED
  ) {

    connectWifi();


    if (
      WiFi.status() != WL_CONNECTED
    ) {

      return false;
    }
  }


  HTTPClient http;


  String url =
    ingestUrl();


  if (
    !http.begin(
      wifiClient,
      url
    )
  ) {

    Serial.println(
      "HTTP begin failed"
    );

    return false;
  }


  http.setTimeout(3000);


  http.addHeader(
    "Content-Type",
    "application/x-www-form-urlencoded"
  );


  http.addHeader(
    "X-Api-Key",
    API_KEY
  );


  http.addHeader(
    "Connection",
    "close"
  );


  // ----------------------------------------------------
  // Build POST body
  // ----------------------------------------------------

  String body =
    "api_key=";

  body += API_KEY;


  body +=
    "&distance_cm=";

  body +=
    String(
      distanceCm,
      2
    );


  // The backend derives the water level from raw distance and this calibrated datum.

  body +=
    "&sensor_height_cm=";

  body +=
    String(
      REFERENCE_HEIGHT_CM,
      2
    );


  body +=
    "&water_level_cm=";

  body +=
    String(
      waterLevelCm,
      2
    );

  const uint64_t nowUs = (uint64_t)esp_timer_get_time();
  const uint64_t ageSeconds = nowUs >= sampledAtUs
    ? (nowUs - sampledAtUs) / 1000000ULL
    : 0;
  char readingAge[24];
  snprintf(
    readingAge,
    sizeof(readingAge),
    "%llu",
    (unsigned long long)ageSeconds
  );
  body += "&reading_age_seconds=";
  body += readingAge;


  if (
    uid != NULL &&
    uid[0] != '\0'
  ) {

    body +=
      "&record_uid=";

    body += uid;
  }


  // ----------------------------------------------------
  // Send POST request
  // ----------------------------------------------------

  int code =
    http.POST(body);


  String response =
    http.getString();


  http.end();


  // ----------------------------------------------------
  // Display server response
  // ----------------------------------------------------

  Serial.print("HTTP ");
  Serial.print(code);
  Serial.print(" ");

  Serial.println(response);


  // HTTP 2xx = success

  return
    code >= 200 &&
    code < 300;
}


// ======================================================
// ADD READING TO LOCAL QUEUE
// ======================================================

void enqueueReading(
  float distanceCm,
  float waterLevelCm
) {

  if (queueCount >= QUEUE_MAX) {
    if (queueOverflowReadings < 0xFFFFFFFFUL) {
      queueOverflowReadings++;
    }
    if (!queueOverflowWarned) {
      Serial.println(
        "WARNING: local queue full; preserving older readings and skipping new samples."
      );
      queueOverflowWarned = true;
    }
    return;
  }

  if (queueOverflowReadings > 0) {
    Serial.print("Queue recovered; ");
    Serial.print(queueOverflowReadings);
    Serial.println(" new samples could not be queued while it was full.");
    queueOverflowReadings = 0;
    queueOverflowWarned = false;
  }

  int insertAt = queueCount;
  makeUid(queue[insertAt].uid, sizeof(queue[insertAt].uid));
  queue[insertAt].sampledAtUs = (uint64_t)esp_timer_get_time();
  queue[insertAt].distance =
    distanceCm;


  queue[insertAt].waterLevel =
    waterLevelCm;


  queueCount++;


  Serial.print(
    "Queued locally ("
  );

  Serial.print(queueCount);

  Serial.println(
    " waiting)"
  );
}


// ======================================================
// SEND QUEUED READINGS
// ======================================================

void flushQueue(bool priority = false) {

  if (queueCount <= 0) {
    return;
  }

  if (WiFi.status() != WL_CONNECTED) {
    connectWifi();
    return;
  }

  if (lastQueueAttemptAt > 0 &&
      millis() - lastQueueAttemptAt < POST_EVERY_MS &&
      !priority) {
    return;
  }

  lastQueueAttemptAt = millis();
  if (!postReading(
        queue[0].distance,
        queue[0].waterLevel,
        queue[0].uid,
        queue[0].sampledAtUs
      )) {
    Serial.println(
      "Server unreachable - keeping queued readings"
    );
    return;
  }

  // Remove one successful packet per loop so sensor sampling can continue.
  for (int i = 1; i < queueCount; i++) {
    queue[i - 1] = queue[i];
  }
  queueCount--;
  lastQueueAttemptAt = 0;
}


// ======================================================
// MAIN LOOP
// ======================================================

void loop() {

  connectWifi();

  // ----------------------------------------------------
  // 1. READ SENSOR
  // ----------------------------------------------------

  float distance =
    readDistanceCM();


  // ----------------------------------------------------
  // 2. HANDLE SENSOR FAILURE
  // ----------------------------------------------------

  if (
    distance < 0
  ) {

    Serial.println();

    Serial.println(
      "No echo received."
    );

    Serial.println(
      "Reading status        : SENSOR ERROR"
    );

    Serial.println(
      "----------------------------------------"
    );


    flushQueue();
    delay(SAMPLE_EVERY_MS);
    return;
  }


  // ----------------------------------------------------
  // 3. CONVERT DISTANCE TO WATER LEVEL
  // ----------------------------------------------------

  float rawWaterLevel =
    REFERENCE_HEIGHT_CM -
    distance;


  // Prevent negative water level

  if (
    rawWaterLevel < 0
  ) {

    rawWaterLevel = 0;
  }


  // ----------------------------------------------------
  // 4. DISPLAY RAW MEASUREMENT
  // ----------------------------------------------------

  Serial.println();


  Serial.print(
    "Distance              : "
  );

  Serial.print(
    distance,
    2
  );

  Serial.println(
    " cm"
  );


  Serial.print(
    "Calculated level estimate: "
  );

  Serial.print(
    rawWaterLevel,
    2
  );

  Serial.println(
    " cm"
  );

  if (!CALIBRATION_VALIDATED) {
    Serial.println("Calibration            : PENDING FIELD VALIDATION");
    Serial.println("Transmission           : DISABLED");
    Serial.println("----------------------------------------");
    delay(SAMPLE_EVERY_MS);
    return;
  }


  // ----------------------------------------------------
  // 5. PROCESS VALIDATION
  // ----------------------------------------------------

  float priorValidatedLevel = previousValidatedLevel;
  bool urgentReading = false;
  bool validReading =
    processValidation(
      rawWaterLevel
    );


  // ----------------------------------------------------
  // 6. VALID READING
  // ----------------------------------------------------

  if (
    validReading
  ) {

    Serial.println(
      "Validation            : VALID"
    );


    Serial.print(
      "Validated Water Level : "
    );

    Serial.print(
      previousValidatedLevel,
      2
    );

    Serial.println(
      " cm"
    );
    Serial.print("Official alert level   : ");
    Serial.println(warningLabel(previousValidatedLevel));


    Serial.println(
      "Reading Status        : ACCEPTED"
    );


    // --------------------------------------------------
    urgentReading =
      priorValidatedLevel >= 0 &&
      fabs(rawWaterLevel - priorValidatedLevel) > MAX_CHANGE_CM;
    bool postDue =
      !hasQueuedFirstReading ||
      millis() - lastQueuedAt >= POST_EVERY_MS ||
      urgentReading;

    if (postDue) {
      enqueueReading(distance, previousValidatedLevel);
      lastQueuedAt = millis();
      hasQueuedFirstReading = true;
    }
  }


  // ----------------------------------------------------
  // 7. PENDING / ABNORMAL READING
  // ----------------------------------------------------

  else {

    Serial.println(
      "Validation            : PENDING"
    );


    Serial.print(
      "Validated Water Level : "
    );

    Serial.print(
      previousValidatedLevel,
      2
    );

    Serial.println(
      " cm"
    );


    Serial.print(
      "Pending Water Level   : "
    );

    Serial.print(
      pendingLevel,
      2
    );

    Serial.println(
      " cm"
    );


    Serial.print(
      "Confirmation          : "
    );

    Serial.print(
      confirmationCount
    );

    Serial.print(
      " / "
    );

    Serial.println(
      REQUIRED_CONFIRMATIONS
    );


    Serial.println(
      "Reading Status        : TEMPORARILY REJECTED"
    );


    Serial.println(
      "Waiting for consistent readings..."
    );
  }


  // ----------------------------------------------------
  // 8. SEPARATOR
  // ----------------------------------------------------

  Serial.println(
    "----------------------------------------"
  );


  // ----------------------------------------------------
  // 9. WAIT
  // ----------------------------------------------------

  flushQueue(urgentReading);
  delay(SAMPLE_EVERY_MS);
}
