# Capstone Source Code Highlights and Pseudocode

**Project Title:** IoT-Based Flood Real-Time Monitoring and Early Warning System for Daguitan Bridge, Dulag, Leyte

**Purpose:** This document organizes the most relevant implementation source code for the Capstone paper, final defense, system overview, algorithms, and testing discussion.

---

## 1. System Overview

The system uses an ESP32 microcontroller and a JSN-SR04T waterproof ultrasonic sensor to monitor the river water level near Daguitan Bridge. Validated readings are transmitted to a PHP/CodeIgniter platform, stored in a local MySQL database, synchronized with a cloud database, and presented through an MDRRMO web dashboard and resident PWA.

The implementation is divided into the following layers:

1. **Field layer:** ESP32, ultrasonic sensor, Wi-Fi, solar power, battery, and queue
2. **Communication layer:** HTTP ingest and PHP proxy
3. **Backend layer:** CodeIgniter API and monitoring model
4. **Database layer:** Local MySQL and cloud synchronization
5. **Analysis layer:** Trend, rate of rise, and estimated time to threshold
6. **Warning layer:** Green, Yellow, and Red classification
7. **Dissemination layer:** Dashboard, PWA, FCM push notification, SMS, and announcements

### Scope Reminder

River water level is the only environmental measurement used to classify flood alert levels. Weather information, water-level rate, trend, and estimated time to threshold are supplementary and do not determine the Green/Yellow/Red status.

---

## 2. Major Source Code Highlights

### 2.1 ESP32 Sensor Reading

**Relevant file:** `arduino/daguitan_flood_monitor/daguitan_sensor_monitor___Copy.ino`

```cpp
float readDistanceCM()
{
  digitalWrite(TRIG_PIN, LOW);
  delayMicroseconds(2);

  digitalWrite(TRIG_PIN, HIGH);
  delayMicroseconds(10);
  digitalWrite(TRIG_PIN, LOW);

  unsigned long duration = pulseIn(ECHO_PIN, HIGH, 30000);

  if (duration == 0) {
    return -1.0;
  }

  float distance = duration * 0.0343 / 2.0;
  return distance;
}
```

**Pseudocode**

```text
PROCEDURE ReadDistance()
    Set TRIG pin LOW
    Send a 10-microsecond HIGH pulse to TRIG
    Measure ECHO pulse duration

    IF no echo is received THEN
        RETURN invalid distance
    END IF

    distanceInCentimeters = (pulseDuration × 0.0343) / 2
    RETURN distanceInCentimeters
END PROCEDURE
```

**Implementation concept:** The trigger pulse activates the ultrasonic sensor. The returned echo duration is converted into distance using the speed of sound.

---

### 2.2 Water-Level Conversion

The validated water level is calculated from the difference between the reference/sensor height and the measured distance.

```cpp
float waterLevelCm =
  REFERENCE_HEIGHT_CM - distanceCm;
```

**Pseudocode**

```text
PROCEDURE ConvertToWaterLevel(sensorHeight, measuredDistance)
    waterLevel = sensorHeight - measuredDistance

    IF waterLevel is negative THEN
        RETURN invalid measurement
    END IF

    RETURN waterLevel
END PROCEDURE
```

**Formula**

```text
Water Level = Reference Height - Sensor-to-Water Distance
```

---

### 2.3 Consecutive-Reading Validation

The ESP32 accepts small changes immediately and requires repeated confirmations before accepting an abrupt change.

```cpp
if (difference <= MAX_CHANGE_CM) {
  previousValidatedLevel = currentLevel;
  pendingLevel = -1.0;
  confirmationCount = 0;
  return true;
}

if (pendingLevel < 0) {
  pendingLevel = currentLevel;
  confirmationCount = 1;
  return false;
}

if (isSimilarLevel(currentLevel, pendingLevel)) {
  confirmationCount++;
} else {
  pendingLevel = currentLevel;
  confirmationCount = 1;
  return false;
}

if (confirmationCount >= REQUIRED_CONFIRMATIONS) {
  previousValidatedLevel = currentLevel;
  pendingLevel = -1.0;
  confirmationCount = 0;
  return true;
}
```

**Pseudocode**

```text
PROCEDURE ValidateReading(currentLevel)
    IF previousValidatedLevel is unavailable THEN
        previousValidatedLevel = currentLevel
        RETURN VALID
    END IF

    difference = ABS(currentLevel - previousValidatedLevel)

    IF difference <= maximumNormalChange THEN
        previousValidatedLevel = currentLevel
        Clear pending confirmation
        RETURN VALID
    END IF

    IF currentLevel is similar to pendingLevel THEN
        confirmationCount = confirmationCount + 1
    ELSE
        pendingLevel = currentLevel
        confirmationCount = 1
        RETURN PENDING
    END IF

    IF confirmationCount >= requiredConfirmations THEN
        previousValidatedLevel = currentLevel
        Clear pending confirmation
        RETURN VALID
    ELSE
        RETURN PENDING
    END IF
END PROCEDURE
```

**Design purpose:** This reduces false readings caused by sudden sensor spikes or unstable ultrasonic measurements.

---

### 2.4 ESP32 Local Queue

When the server or network is unavailable, readings are temporarily stored in an ESP32 array and transmitted again after connectivity is restored.

```cpp
void enqueueReading(float distanceCm, float waterLevelCm)
{
  if (queueCount >= QUEUE_MAX) {
    queueOverflowReadings++;
    return;
  }

  makeUid(queue[queueCount].uid, sizeof(queue[queueCount].uid));
  queue[queueCount].distance = distanceCm;
  queue[queueCount].waterLevel = waterLevelCm;
  queue[queueCount].sampledAtUs = esp_timer_get_time();
  queueCount++;
}
```

**Pseudocode**

```text
PROCEDURE QueueReading(distance, waterLevel)
    IF queue is full THEN
        Record queue overflow
        RETURN
    END IF

    Create unique record identifier
    Store distance
    Store water level
    Store sampling time
    Increment queue count
END PROCEDURE

PROCEDURE FlushQueue()
    WHILE queue is not empty AND server is reachable DO
        Send first queued reading

        IF send succeeds THEN
            Remove first reading from queue
        ELSE
            Keep reading in queue
            STOP
        END IF
    END WHILE
END PROCEDURE
```

---

### 2.5 Secure Ingest Endpoint

**Relevant files:**

- `application/controllers/Api.php`
- `application/models/Monitor_model.php`
- `daguitan/ingest.php`

The ingest controller accepts sensor POST or PUT data and passes it to the monitoring model.

```php
$this->load->model('Monitor_model');
$input = $this->collect_input();
$result = $this->Monitor_model->ingest($input);
```

The monitoring model verifies the API key and validates the received fields.

```php
if ($key_ok === '' || ! hash_equals($key_ok, $provided)) {
    return array(
        'ok' => FALSE,
        'error' => 'unauthorized',
        'code' => 401
    );
}
```

**Pseudocode**

```text
PROCEDURE ReceiveSensorReading(request)
    IF request method is neither POST nor PUT THEN
        RETURN 405
    END IF

    Extract API key and sensor fields

    IF API key is invalid THEN
        RETURN unauthorized
    END IF

    Validate sensor height
    Validate distance
    Validate water level
    Validate record UID

    IF validation fails THEN
        RETURN appropriate 400 error
    END IF

    IF record UID already exists THEN
        RETURN duplicate acknowledged
    END IF

    Store reading in local database
    Attempt cloud synchronization
    Update monitoring status
    Check warning transition
    Distribute applicable notifications
END PROCEDURE
```

---

### 2.6 Flood Warning Classification

**Relevant file:** `application/helpers/flood_warning_helper.php`

```php
if ($level_cm > $thresholds['red']) {
    return Alert Level 3 - Red Warning;
}

if ($level_cm > $thresholds['yellow']) {
    return Alert Level 2 - Yellow Warning;
}

if ($level_cm > $thresholds['green']) {
    return Alert Level 1 - Green Warning;
}

return Normal;
```

**Pseudocode**

```text
PROCEDURE ClassifyFloodStatus(waterLevel)
    IF waterLevel > redThreshold THEN
        RETURN Red / Alert Level 3
    ELSE IF waterLevel > yellowThreshold THEN
        RETURN Yellow / Alert Level 2
    ELSE IF waterLevel > greenThreshold THEN
        RETURN Green / Alert Level 1
    ELSE
        RETURN Normal
    END IF
END PROCEDURE
```

**Important:** The current prototype configuration uses `13.44 cm`, `24.12 cm`, and `35.26 cm` as green, yellow, and red thresholds in the actual implementation. These are configurable prototype values and must be replaced or confirmed with MDRRMO-approved Daguitan Bridge field threshold values before final submission and real deployment.

---

### 2.7 Rate of Rise and Water-Level Trend

**Relevant file:** `application/models/Monitor_model.php`

```php
$minutes = max(0.2, ($latest['ts'] - $prev['ts']) / 60);
$rate = ($latest['water_level_cm'] - $prev['water_level_cm']) / $minutes;

if ($rate > 0.01) {
    return 'rising';
}

if ($rate < -0.01) {
    return 'falling';
}

return 'steady';
```

**Pseudocode**

```text
PROCEDURE CalculateTrend(readingHistory)
    latestReading = most recent reading
    referenceReading = oldest or approximately 60-second-old reading

    elapsedMinutes = (latestTime - referenceTime) / 60
    IF elapsedMinutes is below minimum THEN
        elapsedMinutes = minimum value
    END IF

    rate = (latestWaterLevel - referenceWaterLevel) / elapsedMinutes

    IF rate > 0.01 cm/min THEN
        RETURN Rising
    ELSE IF rate < -0.01 cm/min THEN
        RETURN Falling
    ELSE
        RETURN Steady
    END IF
END PROCEDURE
```

**Formula**

```text
Rate of Rise = (Latest Water Level - Previous Water Level)
               / Elapsed Time in Minutes
```

This value is analytical only. It does not change the warning classification.

---

### 2.8 Estimated Time to Threshold

**Relevant file:** `application/models/Monitor_model.php`

```php
if (! is_finite($rate_cm_min) || $rate_cm_min <= 0.01) {
    return 'No rising trend';
}

$target = $warning_level === 'normal'
    ? $green
    : ($warning_level === 'green'
        ? $yellow
        : ($warning_level === 'yellow' ? $red : NULL));

$gap_cm = $target - $level_cm;
$minutes = $gap_cm / $rate_cm_min;
```

**Pseudocode**

```text
PROCEDURE EstimateTimeToThreshold(waterLevel, risingRate, alertLevel)
    IF risingRate <= minimumRisingRate THEN
        RETURN "No rising trend"
    END IF

    IF alertLevel is Normal THEN
        target = greenThreshold
    ELSE IF alertLevel is Green THEN
        target = yellowThreshold
    ELSE IF alertLevel is Yellow THEN
        target = redThreshold
    ELSE
        RETURN "At or above Alert Level 3"
    END IF

    gap = target - waterLevel

    IF gap <= 0 THEN
        RETURN "Threshold reached"
    END IF

    estimatedMinutes = gap / risingRate
    RETURN formatted estimated time
END PROCEDURE
```

The result is an estimate based on the observed rate and must not be represented as a guaranteed flood prediction.

---

### 2.9 Hybrid Database Synchronization

**Relevant file:** `application/models/Sync_model.php`

```php
$this->db
    ->where_in('sync_status', array('pending', 'failed'))
    ->order_by('id', 'ASC')
    ->limit($limit)
    ->get()->result_array();
```

The synchronization module selects unsynchronized readings and attempts to copy them to the cloud database. Successful records are marked as synced; failed records remain pending.

**Pseudocode**

```text
PROCEDURE SynchronizePendingReadings()
    Retrieve records with sync_status = pending or failed

    FOR EACH record DO
        IF cloud database is reachable THEN
            Insert or update record in cloud database

            IF operation succeeds THEN
                Mark local record as synced
                Store synchronization timestamp
            ELSE
                Mark local record as failed
            END IF
        ELSE
            Keep records pending
            RETURN offline status
        END IF
    END FOR

    RETURN synchronization summary
END PROCEDURE
```

**Offline/resume behavior**

```text
IF Internet is unavailable THEN
    Continue storing readings locally
    Mark readings as pending
ELSE
    Automatically or manually copy pending readings to cloud
END IF
```

---

### 2.10 Warning and Notification Dissemination

After ingesting a reading, the API checks the previous and current warning levels.

```php
if (! empty($result['ok']) && empty($result['duplicate'])
    && isset($result['monitor'])) {

    $this->Admin_portal_model->sync_alerts_from_monitor(
        $result['monitor'],
        NULL,
        $previous_warning_level
    );
}
```

Automatic SMS is additionally triggered only for an applicable Yellow or Red transition.

**Pseudocode**

```text
PROCEDURE DisseminateWarning(previousStatus, currentStatus)
    IF currentStatus is the same as previousStatus THEN
        RETURN
    END IF

    Save alert record
    Update MDRRMO dashboard
    Send FCM/push notification if enabled
    Send SMS if automatic SMS is enabled
    Publish resident PWA update
END PROCEDURE
```

The notification channels operate as supplementary warning dissemination. MDRRMO personnel remain responsible for official direction and judgment.

---

## 3. Complete Main System Pseudocode

```text
BEGIN FLOOD_MONITORING_SYSTEM

1. Initialize ESP32
2. Connect to Wi-Fi
3. Configure ultrasonic trigger and echo pins
4. Start local reading queue

LOOP continuously:
    distance = MeasureUltrasonicDistance()

    IF distance is invalid THEN
        Display sensor failure
        CONTINUE
    END IF

    waterLevel = ReferenceHeight - distance
    validatedReading = ValidateReading(waterLevel)

    IF validatedReading is confirmed THEN
        Queue or transmit:
            record UID
            distance
            water level
            sensor height
            reading time

        IF server is unavailable THEN
            Store packet in ESP32 queue
        ELSE
            Flush queued packets
        END IF
    END IF
END LOOP

FOR EACH packet received by PHP backend:
    Verify API key
    Validate all sensor fields
    Check for duplicate record UID

    IF data is valid THEN
        Store record in local MySQL database
        Mark as pending when cloud synchronization is unavailable

        Retrieve recent reading history
        Calculate rate of water-level rise
        Determine trend
        Estimate time to the next threshold

        Compare water level with:
            Green threshold
            Yellow threshold
            Red threshold

        Assign Normal, Green, Yellow, or Red status

        Update dashboard and resident PWA
        Save alert and announcement records

        IF status changed to Green, Yellow, or Red THEN
            Send configured push notifications
            Send configured SMS alerts
        END IF

        IF Internet is available THEN
            Synchronize pending records to cloud database
        END IF
    END IF
END FOR

END FLOOD_MONITORING_SYSTEM
```

---

## 4. Suggested Capstone Paper Sections

### Chapter 3: System Development

- **System Architecture:** ESP32, ultrasonic sensor, PHP/CodeIgniter, MySQL, cloud database, PWA, notifications
- **Data Flow Diagram:** Sensor → ESP32 → API → database → dashboard/PWA
- **Database Design:** `water_readings`, `users`, `announcements`, and synchronization fields
- **Hardware Configuration:** ESP32 D5/D18, JSN-SR04T, voltage divider, solar power, battery, relay/speaker
- **Algorithm:** Consecutive-reading validation
- **Algorithm:** Flood threshold classification
- **Algorithm:** Rate/trend calculation
- **Algorithm:** Estimated time to threshold
- **Offline Design:** ESP32 queue and cloud synchronization
- **Warning Dissemination:** Dashboard, push, SMS, and announcements

### Chapter 4: System Implementation and Testing

Use these evidence groups:

1. Successful Wi-Fi connection
2. Successful ultrasonic sensor distance readings
3. Successful water-level conversion
4. Invalid reading and confirmation behavior
5. Local queue and retry behavior
6. HTTP 200 ingest responses
7. Local database storage
8. Cloud synchronization
9. Green/Yellow/Red transition
10. Trend and estimated-time result
11. Push and SMS dissemination
12. PWA dashboard display

---

## 5. Test Cases for Paper Documentation

| Test Case | Input or Condition | Expected Result |
|---|---|---|
| Valid sensor reading | Distance produces water level within 0–2000 cm | Reading is stored and dashboard is updated |
| Invalid echo | Echo pulse duration is zero | Invalid measurement is not transmitted |
| Normal change | Change is within maximum normal change | Reading is accepted |
| Sudden spike | Change exceeds maximum normal change | Reading remains pending until confirmed |
| Confirmed abrupt change | Same suspicious level appears three times | Reading is accepted |
| Below green threshold | Level is at or below configured green threshold | Normal status |
| Green condition | Level exceeds green threshold | Green / Alert Level 1 |
| Yellow condition | Level exceeds yellow threshold | Yellow / Alert Level 2 |
| Red condition | Level exceeds red threshold | Red / Alert Level 3 |
| Rising trend | Rate is greater than 0.01 cm/min | Trend is Rising |
| Falling trend | Rate is less than -0.01 cm/min | Trend is Falling |
| Stable trend | Rate is near zero | Trend is Steady |
| No rising trend | Rate is not positive enough | ETA reports no rising trend |
| Server unavailable | ESP32 cannot connect to PHP API | Reading is queued |
| Internet unavailable | Cloud database cannot be reached | Reading remains pending locally |
| Internet restored | Cloud connection becomes available | Pending readings are synchronized |
| Duplicate reading | Same record UID is received twice | Duplicate is acknowledged; record is not duplicated |
| Invalid API key | API key does not match server key | 401 unauthorized response |

---

## 6. Current Prototype and Documentation Notes

- The current ESP32 and backend use configurable development thresholds.
- The actual implementation currently highlights 13.44 cm, 24.12 cm, and 35.26 cm in the monitoring configuration.
- The prototype sensor height/reference must remain clearly documented as a development calibration value until MDRRMO confirms field markings.
- The development trend implementation currently checks readings at approximately a 60-second interval.
- The intended specification may use a 5-minute interval; the paper should present the final implemented interval consistently.
- Weather API data is supplementary and must not be included as an input to flood classification.
- SMS is an additional warning channel and does not replace FCM, the dashboard, PWA, or MDRRMO judgment.
- The system should not be described as AI-based or as a guaranteed flood prediction system.
