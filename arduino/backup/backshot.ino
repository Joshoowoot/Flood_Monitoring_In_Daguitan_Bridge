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
  - Remote notification records

  ESP32 independently controls the local RED siren.
*/


// ======================================================
// LIBRARIES
// ======================================================

#include <WiFi.h>
#include <HTTPClient.h>


// ======================================================
// PIN CONFIGURATION
// ======================================================

const int TRIG_PIN = 5;   // ESP32 D5 / GPIO 5
const int ECHO_PIN = 18;  // ESP32 D18 / GPIO 18

// Prototype water-level boundaries (cm), based on the supplied
// final converted values. These are waterLevelCm values, not sensor
// distance measurements.
//   0-13.44 cm: White
//   Above 13.44 to 24.12 cm: Alert Level 1
//   Above 24.12 to 35.26 cm: Alert Level 2
//   Above 35.26 cm: Alert Level 3
const float GREEN_ALERT1_THRESHOLD_CM = 13.44f;
const float YELLOW_ALERT2_THRESHOLD_CM = 24.12f;
const float RED_ALERT3_THRESHOLD_CM = 35.26f;

// Siren relay input: GPIO26. Set false if your tested relay is active-HIGH.
const int RELAY_PIN = 26;
const bool RELAY_ACTIVE_LOW = false;
const int RELAY_ON_LEVEL = RELAY_ACTIVE_LOW ? LOW : HIGH;
const int RELAY_OFF_LEVEL = RELAY_ACTIVE_LOW ? HIGH : LOW;

// Tracks last command, not the physical condition of the relay.
bool sirenCommandedOn = false;

void updateLocalSiren(float validatedWaterLevelCm) {
  bool shouldSound = (validatedWaterLevelCm > RED_ALERT3_THRESHOLD_CM);
  if (shouldSound != sirenCommandedOn) {
    digitalWrite(RELAY_PIN, shouldSound ? RELAY_ON_LEVEL : RELAY_OFF_LEVEL);
    sirenCommandedOn = shouldSound;
    Serial.println(shouldSound ? "  RELAY EVENT       : ON (ALERT LEVEL 3 confirmed)" :
                                    "  RELAY EVENT       : OFF (below ALERT LEVEL 3 confirmed)");
  }
}

const char* warningName(float level) {
  if (level > RED_ALERT3_THRESHOLD_CM) return "ALERT LEVEL 3";
  if (level > YELLOW_ALERT2_THRESHOLD_CM) return "ALERT LEVEL 2";
  if (level > GREEN_ALERT1_THRESHOLD_CM) return "ALERT LEVEL 1";
  return "NORMAL / WHITE";
}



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

// Set your Wi-Fi information in secrets.h.
// DO NOT share your Wi-Fi password with anyone.

<<<<<<< Updated upstream
=======
const char* WIFI_SSID     = "Mauro uro";
const char* WIFI_PASSWORD = "MAYETIMAK";
>>>>>>> Stashed changes

// ======================================================
// SERVER CONFIGURATION
// ======================================================

// PC running XAMPP / CodeIgniter
const char* PC_IP = "192.168.100.207";

// API_KEY in secrets.h must match monitor_api_key in application/config/secrets.php.
#include "secrets.h"


// ======================================================
// SERVER ENDPOINT
// ======================================================

String ingestUrl() {

  String url = "http://";
  url += PC_IP;
  url += "/Flood_Monitoring_In_Daguitan_Bridge/index.php/api/ingest";

  return url;
}


// ======================================================
// SENSOR CONFIGURATION
// ======================================================

// TEMPORARY DEVELOPMENT VALUE.
//
// This is NOT the final Daguitan Bridge reference height.
//
// It will be replaced after measuring/calibrating
// the prototype.
const float REFERENCE_HEIGHT_CM = 70.37;
// const float REFERENCE_HEIGHT_CM = 54.37;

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

// Sample and queue a validated reading every second.
const unsigned long SENSOR_EVERY_MS = 1000;
const unsigned long POST_EVERY_MS = 1000;

// Maximum time allowed for an individual HTTP request.
// Network calls remain synchronous; this limits, but does not eliminate, blocking.
const unsigned long HTTP_TIMEOUT_MS = 1500;
const unsigned long QUEUE_RETRY_MS = 1000;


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

  char uid[32];
};


// ======================================================
// NETWORK VARIABLES
// ======================================================

WiFiClient wifiClient;

unsigned long lastSensorMs = 0;
unsigned long lastPostMs = 0;
unsigned long lastWifiAttemptMs = 0;
unsigned long lastQueueAttemptMs = 0;
bool firstSample = true;
bool firstPost = true;
bool wifiAttemptStarted = false;

// Last accepted measurement for the scheduled 10-second upload.
float latestAcceptedDistance = -1.0f;
float latestAcceptedLevel = -1.0f;
bool haveAcceptedReading = false;


// Temporary local queue
QueuedReading queue[QUEUE_MAX];

int queueCount = 0;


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
// VERTICAL SERIAL MONITOR REPORT (after global declarations)
// ======================================================

void printReadingReport(float distance, float rawLevel, bool accepted) {
  Serial.println();
  Serial.println("================================================");
  Serial.println("          DAGUITAN WATER MONITOR");
  Serial.println("------------------------------------------------");
  Serial.print  ("  UPTIME            : "); Serial.print(millis() / 1000UL); Serial.println(" s");
  if (distance < 0) {
    Serial.println("  SENSOR            : ERROR - NO ECHO");
    Serial.println("  DISTANCE          : UNAVAILABLE");
    Serial.println("  RAW WATER LEVEL   : UNAVAILABLE");
  } else {
    Serial.println("  SENSOR            : OK");
    Serial.print  ("  DISTANCE          : "); Serial.print(distance, 2); Serial.println(" cm");
    Serial.print  ("  RAW WATER LEVEL   : "); Serial.print(rawLevel, 2); Serial.println(" cm");
  }
  Serial.print("  VALIDATION        : ");
  if (distance < 0) Serial.println("SENSOR ERROR");
  else Serial.println(accepted ? "ACCEPTED" : "PENDING - WAITING FOR CONFIRMATION");
  if (previousValidatedLevel < 0) {
    Serial.println("  VALIDATED LEVEL   : NONE YET");
    Serial.println("  WARNING           : UNKNOWN");
  } else {
    Serial.print  ("  VALIDATED LEVEL   : "); Serial.print(previousValidatedLevel, 2); Serial.println(" cm");
    Serial.print  ("  WARNING           : "); Serial.println(warningName(previousValidatedLevel));
  }
  if (distance >= 0 && !accepted) {
    Serial.print  ("  PENDING LEVEL     : "); Serial.print(pendingLevel, 2); Serial.println(" cm");
    Serial.print  ("  CONFIRMATIONS     : "); Serial.print(confirmationCount);
    Serial.print(" / "); Serial.println(REQUIRED_CONFIRMATIONS);
  }
  Serial.print  ("  SIREN COMMAND     : "); Serial.println(sirenCommandedOn ? "ON" : "OFF");
  Serial.print  ("  WI-FI             : "); Serial.println(WiFi.status() == WL_CONNECTED ? "CONNECTED" : "DISCONNECTED");
  Serial.print  ("  UNSENT RECORDS    : "); Serial.println(queueCount);
  if (distance < 0) Serial.println("  NOTE              : Last siren state retained");
  else if (!accepted) Serial.println("  NOTE              : Siren uses last validated level");
  Serial.println("================================================");
}


// ======================================================
// SETUP
// ======================================================

void setup() {

  // Set the relay inactive before configuring the GPIO as output.
  digitalWrite(RELAY_PIN, RELAY_OFF_LEVEL);
  pinMode(RELAY_PIN, OUTPUT);

  Serial.begin(115200);
  Serial.print("Ingest URL: ");
  Serial.println(ingestUrl());

  pinMode(TRIG_PIN, OUTPUT);
  pinMode(ECHO_PIN, INPUT);

  // Make sure trigger starts LOW
  digitalWrite(TRIG_PIN, LOW);

  delay(1000);

  Serial.println();
  Serial.println("========================================");
  Serial.println(" DAGUITAN BRIDGE WATER MONITOR");
  Serial.println(" ESP32 FIELD MONITORING DEVICE");
  Serial.println("========================================");
  Serial.println("System starting...");
  Serial.println();

  connectWifi();
}


// ======================================================
// CONNECT TO WI-FI
// ======================================================

void connectWifi() {
  if (WiFi.status() == WL_CONNECTED) {
    return;
  }

  // Start association without waiting for the connection to finish.
  WiFi.mode(WIFI_STA);
  WiFi.setSleep(false);
  WiFi.begin(WIFI_SSID, WIFI_PASSWORD);
  wifiAttemptStarted = true;
  lastWifiAttemptMs = millis();
  Serial.println("Wi-Fi connection attempt started (nonblocking).");
}

void maintainWifi(unsigned long now) {
  static bool previouslyConnected = false;
  bool connected = WiFi.status() == WL_CONNECTED;

  if (connected && !previouslyConnected) {
    Serial.print("Wi-Fi connected. ESP32 IP: ");
    Serial.println(WiFi.localIP());
    Serial.print("Server URL: ");
    Serial.println(ingestUrl());
  }
  previouslyConnected = connected;

  if (!connected &&
      (!wifiAttemptStarted || now - lastWifiAttemptMs >= WIFI_RETRY_MS)) {
    connectWifi();
  }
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

  snprintf(
    dest,
    n,
    "esp-%04X-%lu",
    (unsigned)(
      ESP.getEfuseMac() & 0xFFFF
    ),
    (unsigned long)millis()
  );
}


// ======================================================
// POST READING TO SERVER
// ======================================================

bool postReading(
  float distanceCm,
  float waterLevelCm,
  const char* uid
) {

  // Sensor/relay control must not wait for Wi-Fi association.
  if (WiFi.status() != WL_CONNECTED) {
    return false;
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


  http.setConnectTimeout(HTTP_TIMEOUT_MS);
  http.setTimeout(HTTP_TIMEOUT_MS);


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


  /*
    The backend expects sensor_height_cm
    and calculates water_level_m.

    Therefore we send the same reference height
    used by this ESP32.
  */

  body +=
    "&sensor_height_cm=";

  body +=
    String(
      REFERENCE_HEIGHT_CM,
      2
    );


  /*
    Send the validated water level directly.

    The current backend accepts water_level_m,
    so convert centimeters to meters.
  */

  body +=
    "&water_level_m=";

  body +=
    String(
      waterLevelCm / 100.0,
      3
    );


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


  String response = http.getString();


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

  if (
    queueCount >= QUEUE_MAX
  ) {

    // Drop oldest unread packet

    for (
      int i = 1;
      i < QUEUE_MAX;
      i++
    ) {

      queue[i - 1] =
        queue[i];
    }


    queueCount =
      QUEUE_MAX - 1;


    Serial.println(
      "Local queue full - dropped oldest unread packet"
    );
  }


  makeUid(
    queue[queueCount].uid,
    sizeof(queue[queueCount].uid)
  );


  queue[queueCount].distance =
    distanceCm;


  queue[queueCount].waterLevel =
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

void flushQueue() {
  if (queueCount == 0 || WiFi.status() != WL_CONNECTED) {
    return;
  }

  // Send at most one record each transmission cycle.
  // This avoids an unbounded loop through backlogged records.
  if (!postReading(queue[0].distance, queue[0].waterLevel, queue[0].uid)) {
    Serial.println("Reading upload failed - queued packet retained.");
    return;
  }

  for (int i = 1; i < queueCount; i++) {
    queue[i - 1] = queue[i];
  }
  queueCount--;
}


// ======================================================
// MAIN LOOP
// ======================================================

void loop() {
  unsigned long now = millis();
  maintainWifi(now);

  // Read and validate the sensor approximately once per second.
  if (firstSample || now - lastSensorMs >= SENSOR_EVERY_MS) {
    firstSample = false;
    lastSensorMs = now;

    float distance = readDistanceCM();
    float rawWaterLevel = -1.0f;
    bool accepted = false;

    if (distance >= 0.0f) {
      rawWaterLevel = REFERENCE_HEIGHT_CM - distance;
      if (rawWaterLevel < 0.0f) rawWaterLevel = 0.0f;
      accepted = processValidation(rawWaterLevel);

      if (accepted) {
        // Local warning always runs before network operations.
        updateLocalSiren(previousValidatedLevel);
        latestAcceptedDistance = distance;
        latestAcceptedLevel = previousValidatedLevel;
        haveAcceptedReading = true;
      }
    }
    // Do not change the siren on missing or unvalidated measurements.
    printReadingReport(distance, rawWaterLevel, accepted);
  }

  // Queue the most recent validated reading every two seconds.
  now = millis();
  if (firstPost || now - lastPostMs >= POST_EVERY_MS) {
    firstPost = false;
    lastPostMs = now;
    if (haveAcceptedReading) enqueueReading(latestAcceptedDistance, latestAcceptedLevel);
  }

  // Attempt to upload one queued record every two seconds.
  // HTTP is synchronous and can temporarily delay the next sample.
  now = millis();
  if (now - lastQueueAttemptMs >= QUEUE_RETRY_MS) {
    lastQueueAttemptMs = now;
    flushQueue();
  }

  delay(5);
}
