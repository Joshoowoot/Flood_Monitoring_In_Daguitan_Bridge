
/*
 * ==========================================================
 * ESP32 SIREN AND RELAY DIAGNOSTIC TESTING SYSTEM
 * ==========================================================
 * Project:
 * IoT-Based Flood Real-Time Monitoring and Early Warning
 * System for Daguitan Bridge, Dulag, Leyte
 *
 * Hardware:
 * - ESP32 DevKit V1 (ESP-WROOM-32)
 * - 5V Single-Channel Relay Module
 * - DC Electronic Siren
 *
 * Communication: Serial Monitor (115200 baud)
 * ==========================================================
 */

// ==========================================================
// HARDWARE CONFIGURATION
// ==========================================================

const uint8_t RELAY_PIN = 26;

const bool ACTIVE_LOW_RELAY = true;

const uint8_t RELAY_ON  = ACTIVE_LOW_RELAY ? LOW : HIGH;
const uint8_t RELAY_OFF = ACTIVE_LOW_RELAY ? HIGH : LOW;

// ==========================================================
// TIMING CONFIGURATION
// ==========================================================

const unsigned long MAX_ON_TIME = 10000;
const unsigned long SHORT_TEST_TIME = 2000;
const unsigned long LONG_TEST_TIME = 5000;

const unsigned long PULSE_ON_TIME = 1000;
const unsigned long PULSE_OFF_TIME = 1000;
const uint8_t TOTAL_PULSES = 3;

const unsigned long EMERGENCY_ON_TIME = 3000;
const unsigned long EMERGENCY_OFF_TIME = 1000;
const uint8_t EMERGENCY_PULSES = 3;

// ==========================================================
// OPERATING MODES
// ==========================================================

enum TestMode {
  IDLE,
  MANUAL,
  SHORT_TEST,
  LONG_TEST,
  PULSE_TEST,
  EMERGENCY_TEST
};

TestMode currentMode = IDLE;

// ==========================================================
// SYSTEM VARIABLES
// ==========================================================

bool sirenActive = false;

unsigned long relayStartTime = 0;
unsigned long phaseStartTime = 0;
unsigned long systemStartTime = 0;

unsigned long totalActivations = 0;
unsigned long totalRuntime = 0;

uint8_t completedPulses = 0;

// ==========================================================
// RELAY CONTROL
// ==========================================================

void setSiren(bool state) {

  if (state == sirenActive) {
    return;
  }

  unsigned long now = millis();

  if (state) {

    digitalWrite(RELAY_PIN, RELAY_ON);

    sirenActive = true;
    relayStartTime = now;
    totalActivations++;

    Serial.println("[RELAY] ON - Siren activated");

  } else {

    digitalWrite(RELAY_PIN, RELAY_OFF);

    totalRuntime += now - relayStartTime;
    sirenActive = false;

    Serial.println("[RELAY] OFF - Siren deactivated");
  }
}

// ==========================================================
// STOP ALL OPERATIONS
// ==========================================================

void stopAllTests(const char* reason) {

  setSiren(false);

  currentMode = IDLE;
  completedPulses = 0;

  Serial.print("[STOP] ");
  Serial.println(reason);
}

// ==========================================================
// MODE NAME
// ==========================================================

const char* getModeName() {

  switch (currentMode) {

    case IDLE:
      return "IDLE";

    case MANUAL:
      return "MANUAL";

    case SHORT_TEST:
      return "SHORT TEST";

    case LONG_TEST:
      return "LONG TEST";

    case PULSE_TEST:
      return "PULSE TEST";

    case EMERGENCY_TEST:
      return "EMERGENCY TEST";

    default:
      return "UNKNOWN";
  }
}

// ==========================================================
// SERIAL MONITOR MENU
// ==========================================================

void printMenu() {

  Serial.println();
  Serial.println("========================================");
  Serial.println("   ESP32 SIREN DIAGNOSTIC TEST SYSTEM");
  Serial.println("========================================");
  Serial.println(" COMMAND       FUNCTION");
  Serial.println("----------------------------------------");
  Serial.println(" 1             Manual siren ON");
  Serial.println(" 0             Siren OFF / Cancel test");
  Serial.println(" 2             Short test (2 seconds)");
  Serial.println(" 3             Long test (5 seconds)");
  Serial.println(" 4             Pulse test (3 pulses)");
  Serial.println(" 5             Emergency simulation");
  Serial.println(" S             Display system status");
  Serial.println(" R             Reset statistics");
  Serial.println(" X             Emergency stop");
  Serial.println(" H             Display help menu");
  Serial.println("----------------------------------------");
  Serial.println(" Safety limit: 10 seconds continuous ON");
  Serial.println("========================================");
  Serial.println();
}

// ==========================================================
// SYSTEM STATUS
// ==========================================================

void printStatus() {

  unsigned long now = millis();

  unsigned long runtime = totalRuntime;

  if (sirenActive) {
    runtime += now - relayStartTime;
  }

  Serial.println();
  Serial.println("========== SYSTEM STATUS ==============");

  Serial.print("Relay GPIO       : ");
  Serial.println(RELAY_PIN);

  Serial.print("Relay type       : ");
  Serial.println(
    ACTIVE_LOW_RELAY ? "ACTIVE LOW" : "ACTIVE HIGH"
  );

  Serial.print("Operating mode   : ");
  Serial.println(getModeName());

  Serial.print("Siren command    : ");
  Serial.println(sirenActive ? "ON" : "OFF");

  Serial.print("GPIO output      : ");
  Serial.println(
    digitalRead(RELAY_PIN) == HIGH ? "HIGH" : "LOW"
  );

  Serial.print("Total activations: ");
  Serial.println(totalActivations);

  Serial.print("Total ON time    : ");
  Serial.print(runtime / 1000.0, 2);
  Serial.println(" seconds");

  Serial.print("System uptime    : ");
  Serial.print((now - systemStartTime) / 1000);
  Serial.println(" seconds");

  Serial.print("Safety limit     : ");
  Serial.print(MAX_ON_TIME / 1000);
  Serial.println(" seconds");

  Serial.println("========================================");
  Serial.println();
}

// ==========================================================
// START TEST
// ==========================================================

void startTest(TestMode mode) {

  // Stop any previous test before starting another.
  setSiren(false);

  currentMode = mode;
  completedPulses = 0;

  Serial.println();
  Serial.print("[TEST] Starting ");
  Serial.println(getModeName());

  setSiren(true);
  phaseStartTime = millis();
}

// ==========================================================
// PROCESS SERIAL COMMANDS
// ==========================================================

void processCommand(char command) {

  switch (command) {

    case '1':
      if (currentMode == MANUAL && sirenActive) {
        Serial.println("[INFO] Siren is already ON.");
      } else {
        startTest(MANUAL);
      }
      break;

    case '0':
      stopAllTests("Manual stop");
      break;

    case '2':
      startTest(SHORT_TEST);
      break;

    case '3':
      startTest(LONG_TEST);
      break;

    case '4':
      startTest(PULSE_TEST);
      break;

    case '5':
      startTest(EMERGENCY_TEST);
      break;

    case 's':
    case 'S':
      printStatus();
      break;

    case 'r':
    case 'R':

      if (currentMode != IDLE) {
        Serial.println(
          "[WARNING] Stop the active test first."
        );
        break;
      }

      totalActivations = 0;
      totalRuntime = 0;

      Serial.println("[SYSTEM] Statistics reset.");
      break;

    case 'x':
    case 'X':
      stopAllTests("EMERGENCY STOP ACTIVATED");
      break;

    case 'h':
    case 'H':
    case '?':
      printMenu();
      break;

    case '\r':
    case '\n':
    case ' ':
    case '\t':
      break;

    default:
      Serial.print("[ERROR] Invalid command: ");
      Serial.println(command);
      Serial.println("Send H to display the menu.");
      break;
  }
}

// ==========================================================
// PULSE PATTERN CONTROLLER
// ==========================================================

void updatePulseTest(
  unsigned long now,
  unsigned long onTime,
  unsigned long offTime,
  uint8_t targetPulses
) {

  if (sirenActive) {

    if (now - phaseStartTime >= onTime) {

      setSiren(false);
      completedPulses++;

      Serial.print("[TEST] Completed pulse ");
      Serial.print(completedPulses);
      Serial.print("/");
      Serial.println(targetPulses);

      phaseStartTime = now;

      if (completedPulses >= targetPulses) {

        currentMode = IDLE;

        Serial.println("[TEST] Pattern completed.");
      }
    }

  } else {

    if (now - phaseStartTime >= offTime) {

      setSiren(true);
      phaseStartTime = millis();
    }
  }
}

// ==========================================================
// SAFETY MONITOR
// ==========================================================

void checkSafety(unsigned long now) {

  if (
    sirenActive &&
    now - relayStartTime >= MAX_ON_TIME
  ) {

    stopAllTests("Automatic safety shutoff");

    Serial.println(
      "[SAFETY] Maximum continuous ON time reached."
    );
  }
}

// ==========================================================
// NON-BLOCKING TEST CONTROLLER
// ==========================================================

void updateTests(unsigned long now) {

  switch (currentMode) {

    case IDLE:
      break;

    case MANUAL:
      // Managed by the safety monitor.
      break;

    case SHORT_TEST:

      if (now - phaseStartTime >= SHORT_TEST_TIME) {
        stopAllTests("Short test completed");
      }

      break;

    case LONG_TEST:

      if (now - phaseStartTime >= LONG_TEST_TIME) {
        stopAllTests("Long test completed");
      }

      break;

    case PULSE_TEST:

      updatePulseTest(
        now,
        PULSE_ON_TIME,
        PULSE_OFF_TIME,
        TOTAL_PULSES
      );

      break;

    case EMERGENCY_TEST:

      updatePulseTest(
        now,
        EMERGENCY_ON_TIME,
        EMERGENCY_OFF_TIME,
        EMERGENCY_PULSES
      );

      break;
  }
}

// ==========================================================
// INITIALIZATION
// ==========================================================

void setup() {

  // Set the intended OFF state during initialization.
  digitalWrite(RELAY_PIN, RELAY_OFF);
  pinMode(RELAY_PIN, OUTPUT);
  digitalWrite(RELAY_PIN, RELAY_OFF);

  Serial.begin(115200);

  systemStartTime = millis();

  Serial.println();
  Serial.println("[SYSTEM] ESP32 initialized.");
  Serial.println("[SYSTEM] Relay initialized.");
  Serial.println("[SYSTEM] Siren command is OFF.");
  Serial.println("[SYSTEM] Safety monitor enabled.");
  Serial.println("[SYSTEM] Ready for testing.");

  printMenu();
}

// ==========================================================
// MAIN PROGRAM LOOP
// ==========================================================

void loop() {

  unsigned long now = millis();

  // Prioritize the safety monitor.
  checkSafety(now);

  // Process one command per loop iteration.
  if (Serial.available() > 0) {

    char command = Serial.read();
    processCommand(command);
  }

  // Update active test without blocking other operations.
  now = millis();

  checkSafety(now);
  updateTests(now);
}
