# Appendix A – Relevant Source Code

**Project** · IoT-Based Flood Real-Time Monitoring and Early Warning System for Daguitan Bridge, Dulag, Leyte

This appendix documented the source code for water-level monitoring, early warning dissemination, resident access, and administrative operations. Station readings were derived from ultrasonic measurements. The time-to-threshold feature estimated when a configured level might be reached under a constant rise rate.

The review compared the listings with the project files. Isolated PHP checks verified the warning boundaries and selected time-to-threshold cases. The other behavior statements described the implementation. Field measurement accuracy, physical siren operation, live connectivity recovery, browser notification delivery, and off-site replication required separate end-to-end evidence.

## A.1 Landing Page

### Purpose of the Source Code

The landing page provided a public entry point to the flood monitoring website.

### Brief Explanation of How It Worked

The public controller loaded the landing page with shared public data. The [landing view](../application/views/landing.php) rendered the page, and [landing.js](../assets/js/landing.js) handled its browser interactions.

### Source File Location and Line Numbers

[application/controllers/Welcome.php, lines 7–13](../application/controllers/Welcome.php#L7-L13)

### Relevant Source Code

```php
	public function index()
	{
		$data = $this->public_data();
		$data['page_title'] = 'Daguitan Flood Monitor';
		$data['nav_page'] = 'home';
		$this->load->view('landing', $data);
	}
```

### Expected System Behavior

Opening the public home page displayed the landing interface with the public information supplied by the controller.

## A.2 Admin Portal

### Purpose of the Source Code

The analytics page gave administrators access to historical monitoring information.

### Brief Explanation of How It Worked

The analytics action required administrator access and combined portal context with historical monitoring data. The [analytics view](../application/views/dash/admin/pages/dashboard_visualizations.php) defined the chart panels, and [admin-analytics.js](../assets/js/admin-analytics.js) rendered the charts.

### Source File Location and Line Numbers

[application/controllers/Admin.php, lines 436–447](../application/controllers/Admin.php#L436-L447)

### Relevant Source Code

```php
	public function analytics()
	{
		$this->require_admin();
		$this->load->model('Admin_portal_model');
		$ctx = $this->Admin_portal_model->portal_context();

		$this->render('analytics', array(
			'page_title'   => 'Admin Analytics',
			'page_heading' => 'Analytics',
			'page_lede'    => '',
		) + $this->dashboard_analytics_data($ctx) + $ctx);
	}
```

### Expected System Behavior

An authorized administrator could open Analytics and view the charts generated from the available monitoring data.

## A.3 User and Resident Portal

### Purpose of the Source Code

The resident portal brought together station conditions and local preparedness information.

### Brief Explanation of How It Worked

The resident controller loaded shared station telemetry and used the signed-in resident's barangay to scope available announcements. It selected active evacuation centers and hazard entries for the [resident portal](../application/views/dash/portal.php).

### Source File Location and Line Numbers

[application/controllers/Portal.php, lines 25–40](../application/controllers/Portal.php#L25-L40)

### Relevant Source Code

```php
		$barangay = (string) $this->session->userdata('auth_barangay');
		$auth_name = (string) $this->session->userdata('auth_name');
		$auth_phone = (string) $this->session->userdata('auth_phone');
		release_auth_session_lock();
		$this->load->model('Monitor_model');
		$live = $this->Monitor_model->get_status($barangay);
		$this->load->model('Admin_portal_model');
		$live['monitor'] = $this->Admin_portal_model->enrich_monitor($live['monitor']);
		$this->load->model('Evacuation_center_model');
		$evacuation_centers = array_values(array_filter($this->Evacuation_center_model->all(), function ($center) {
			return ! empty($center['active']);
		}));
		$this->load->model('Hazard_model');
		$hazards = array_values(array_filter($this->Hazard_model->all(), function ($hazard) {
			return ! empty($hazard['active']);
		}));
```

### Expected System Behavior

A signed-in resident could view the Daguitan Bridge station readings alongside local advisories and active preparedness resources.

## A.4 ESP32 Firmware

### Purpose of the Source Code

The firmware coordinated field measurement, local warning, and delivery of readings to the server.

### Brief Explanation of How It Worked

The ESP32 sampled the sensor and used the latest accepted measurement for periodic queueing. The [active timing constants](../arduino/esp_code/esp_code.ino#L176-L183) set a one-second interval for sampling, queueing, and upload attempts. The two-second comments in the loop did not reflect those values. Synchronous HTTP calls could delay subsequent sampling.

### Source File Location and Line Numbers

[arduino/esp_code/esp_code.ino, lines 827–874](../arduino/esp_code/esp_code.ino#L827-L874)

### Relevant Source Code

```cpp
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
```

### Expected System Behavior

After the first accepted sample, the device could queue the last accepted value again if a new measurement was unavailable or rejected. A newly received packet therefore did not establish that its value came from a new sensor sample.

## A.5 Ultrasonic Sensor Measurement

### Purpose of the Source Code

The measurement routine converted the ultrasonic echo into the distance needed to calculate water level.

### Brief Explanation of How It Worked

The ESP32 sent a 10-microsecond trigger pulse and set a 30,000-microsecond echo timeout. It calculated distance in centimeters as echo duration in microseconds multiplied by 0.0343 cm/µs and divided by two. The main loop subtracted this distance from the firmware reference height of 54.37 cm and clamped negative results to zero. [Reference height](../arduino/esp_code/esp_code.ino#L150)

### Source File Location and Line Numbers

[arduino/esp_code/esp_code.ino, lines 374–415](../arduino/esp_code/esp_code.ino#L374-L415)

### Relevant Source Code

```cpp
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
```

### Expected System Behavior

A valid echo produced a distance measurement. If the echo timed out, the routine returned −1 and the main loop skipped the water-level calculation for that sample.

## A.6 Water-Level Classification

### Purpose of the Source Code

The classification helper converted a water-level reading into a warning category used by the system.

### Brief Explanation of How It Worked

The classifier compared the measured water level in centimeters with the configured thresholds. The checked-in configuration set Green to 13.44 cm, Yellow to 24.12 cm, and Red to 35.26 cm. The classifier used strict greater-than comparisons for all three warnings. The white-boundary comparison used greater-than-or-equal-to, but both branches below or at Green returned Normal. [Threshold settings](../application/data/admin_settings.json#L2-L5) · [Threshold loading and validation](../application/models/Monitor_model.php#L1067-L1103)

### Source File Location and Line Numbers

[application/helpers/flood_warning_helper.php, lines 32–58](../application/helpers/flood_warning_helper.php#L32-L58)

### Relevant Source Code

```php
function flood_warning_classify_cm($level_cm, $thresholds)
{
	if ($level_cm === NULL || ! is_numeric($level_cm) || ! is_finite((float) $level_cm) || (float) $level_cm < 0)
	{
		return array('internal' => 'unavailable', 'level' => 'unavailable', 'label' => 'Alert level unavailable', 'number' => NULL);
	}

	$level_cm = (float) $level_cm;
	if ($level_cm > $thresholds['red'])
	{
		return array('internal' => 'red', 'level' => 'red', 'label' => 'Alert Level 3', 'number' => 3);
	}
	if ($level_cm > $thresholds['yellow'])
	{
		return array('internal' => 'yellow', 'level' => 'yellow', 'label' => 'Alert Level 2', 'number' => 2);
	}
	if ($level_cm > $thresholds['green'])
	{
		return array('internal' => 'green', 'level' => 'green', 'label' => 'ALERT LEVEL 1', 'number' => 1);
	}
	if ($level_cm >= $thresholds['white'])
	{
		return array('internal' => 'normal', 'level' => 'normal', 'label' => 'Normal', 'number' => NULL);
	}

	return array('internal' => 'normal', 'level' => 'normal', 'label' => 'Normal', 'number' => NULL);
}
```

### Expected System Behavior

Under this configuration, valid readings at or below 13.44 cm were Normal. Green covered values above 13.44 cm through 24.12 cm, Yellow covered values above 24.12 cm through 35.26 cm, and Red began above 35.26 cm. An invalid reading produced an unavailable status. The analytics tile said “at or above” for the Red count, but the counting query also used a strict greater-than comparison. [Analytics tile](../application/views/dash/admin/pages/dashboard_visualizations.php#L145) · [Counting query](../application/models/Admin_portal_model.php#L1327)

## A.7 Rate of Rise

### Purpose of the Source Code

The rate calculation measured how quickly the water level changed over time.

### Brief Explanation of How It Worked

The model subtracted an earlier water-level reading from the latest reading and divided the difference in centimeters by elapsed minutes. It selected the most recent comparison at least 60 seconds older or used the oldest available reading when none met that condition. The denominator was at least 0.2 minutes.

### Source File Location and Line Numbers

[application/models/Monitor_model.php, lines 1129–1144](../application/models/Monitor_model.php#L1129-L1144)

### Relevant Source Code

```php
		$rate = 0.0;
		if (count($history) >= 2)
		{
			$latest = $history[count($history) - 1];
			$prev = $history[0];
			foreach (array_reverse($history) as $row)
			{
				if (($latest['ts'] - $row['ts']) >= 60) //Change to 60 seconds for trend calculation demo
				{
					$prev = $row;
					break;
				}
			}
			$minutes = max(0.2, ($latest['ts'] - $prev['ts']) / 60);
			$rate = ($latest['water_level_cm'] - $prev['water_level_cm']) / $minutes;
		}
```

### Expected System Behavior

When two usable readings were available, the calculation produced a signed value in centimeters per minute. A positive value represented a rise, and a negative value represented a fall.

## A.8 Estimated Time to the Next Threshold

### Purpose of the Source Code

The calculation provided an estimated time to reach the next configuWARNING threshold from measured water levels.

### Brief Explanation of How It Worked

For a valid reading from an online station, the model divided the remaining height in centimeters by the recent rise rate in centimeters per minute when the rate exceeded 0.01 cm/min. The calculation assumed a constant rate and was separate from the measured water level and warning classification. [Estimate eligibility](../application/models/Monitor_model.php#L82-L85)

### Source File Location and Line Numbers

[application/models/Monitor_model.php, lines 1038–1065](../application/models/Monitor_model.php#L1038-L1065)

### Relevant Source Code

```php
	public function estimate_time_to_threshold($level_cm, $rate_cm_min, $warning_level, $green, $yellow, $red)
	{
		$rate_cm_min = (float) $rate_cm_min;
		if ( ! is_finite($rate_cm_min) || $rate_cm_min <= 0.01)
		{
			return array('minutes' => NULL, 'label' => 'No rising trend');
		}
		$target = ($warning_level === 'normal') ? $green : (($warning_level === 'green') ? $yellow : (($warning_level === 'yellow') ? $red : NULL));
		if ($target === NULL)
		{
			return array('minutes' => NULL, 'label' => 'At or above Alert Level 3');
		}
		$gap_cm = $target - $level_cm;
		if ($gap_cm <= 0)
		{
			return array('minutes' => 0, 'label' => 'Threshold reached');
		}
		$minutes = $gap_cm / $rate_cm_min;
		if ($minutes > 24 * 60)
		{
			return array('minutes' => $minutes, 'label' => '> 24 hours');
		}
		if ($minutes >= 60)
		{
			return array('minutes' => $minutes, 'label' => round($minutes / 60, 1) . ' hr');
		}
		return array('minutes' => $minutes, 'label' => round($minutes) . ' min');
	}
```

### Expected System Behavior

The estimate was expressed in minutes or hours. It reported zero when the selected threshold had been reached and reported an unavailable estimate if the rise was insufficient or no higher threshold remained. The calculation did not forecast flooding or determine the warning level.

## A.9 Water-Level Trend Detection

### Purpose of the Source Code

The trend routine summarized whether water levels were rising, falling, or steady.

### Brief Explanation of How It Worked

The monitor model rounded the rate to four decimal places and classified values above +0.01 cm/min as rising and below -0.01 cm/min as falling. It classified values within those bounds as steady. The [admin chart](../assets/js/admin-analytics.js) also showed changes between interval averages.

### Source File Location and Line Numbers

[application/models/Monitor_model.php, lines 1146–1155](../application/models/Monitor_model.php#L1146-L1155)

### Relevant Source Code

```php
		$rate = round($rate, 4);
		if ($rate > 0.01)
		{
			return array('trend' => 'rising', 'trend_label' => 'Rising', 'rate_cm_min' => $rate);
		}
		if ($rate < -0.01)
		{
			return array('trend' => 'falling', 'trend_label' => 'Falling', 'rate_cm_min' => $rate);
		}
		return array('trend' => 'steady', 'trend_label' => 'Steady', 'rate_cm_min' => $rate);
```

### Expected System Behavior

The system reported rising above +0.01 cm/min, falling below −0.01 cm/min, and steady within that range, including the boundaries.

## A.10 Automatic Siren Activation

### Purpose of the Source Code

The local siren provided an on-site warning based on the validated water level.

### Brief Explanation of How It Worked

The ESP32 compared each accepted level with its compiled Red threshold of 35.26 cm and changed the relay output only when the commanded state changed. The local comparison was independent of the web portal settings. Editing a portal threshold did not update the firmware constant. [Firmware thresholds](../arduino/esp_code/esp_code.ino#L53-L55)

### Source File Location and Line Numbers

[arduino/esp_code/esp_code.ino, lines 66–74](../arduino/esp_code/esp_code.ino#L66-L74)

### Relevant Source Code

```cpp
void updateLocalSiren(float validatedWaterLevelCm) {
  bool shouldSound = (validatedWaterLevelCm > RED_ALERT3_THRESHOLD_CM);
  if (shouldSound != sirenCommandedOn) {
    digitalWrite(RELAY_PIN, shouldSound ? RELAY_ON_LEVEL : RELAY_OFF_LEVEL);
    sirenCommandedOn = shouldSound;
    Serial.println(shouldSound ? "  RELAY EVENT       : ON (ALERT LEVEL 3 confirmed)" :
                                    "  RELAY EVENT       : OFF (below ALERT LEVEL 3 confirmed)");
  }
}
```

### Expected System Behavior

An accepted level above 35.26 cm commanded the relay on. A level at or below 35.26 cm commanded it off. Missing or rejected samples left the previous command in effect.

## A.11 Push Notifications

### Purpose of the Source Code

Browser push notifications extended the reach of flood alerts and advisories.

### Brief Explanation of How It Worked

The API accepted browser subscriptions, and the notification model stored them for Web Push delivery. Push depended on the applicable settings and an available subscription. The service worker handled the payload after receipt. [Subscription endpoint](../application/controllers/Api.php#L220) · [Notification processing](../application/models/Notification_model.php#L80-L126) · [Web Push service](../application/libraries/Web_push_service.php)

### Source File Location and Line Numbers

[sw.js, lines 28–88](../sw.js#L28-L88)

### Relevant Source Code

```javascript
self.addEventListener('push', (event) => {
  let payload = {};
  if (event.data) {
    try {
      payload = event.data.json();
    } catch (error) {
      payload = { body: event.data.text() };
    }
  }

  const title = typeof payload.title === 'string' && payload.title
    ? payload.title
    : 'Daguitan Flood Monitor';
  const notificationId = Number(payload.notificationId);
  const notificationType = typeof payload.type === 'string' ? payload.type : '';
  const critical = notificationType === 'flood_alert' || notificationType === 'admin_flood_alert';
  const actionTitle = critical
    ? 'View flood alert'
    : notificationType === 'announcement'
      ? 'Read advisory'
      : 'Open update';
  const options = {
    body: typeof payload.body === 'string' ? payload.body : 'A new flood monitoring update is available.',
    icon: './assets/img/dulag-logo.png',
    badge: './assets/icons/pwa-icon-192.png',
    tag: typeof payload.tag === 'string' ? payload.tag : 'daguitan-update',
    data: {
      url: typeof payload.url === 'string' ? payload.url : './',
      type: notificationType,
      notificationId: Number.isSafeInteger(notificationId) ? notificationId : null
    },
    actions: [{ action: 'open', title: actionTitle }],
    timestamp: Date.now(),
    lang: 'en-PH',
    dir: 'auto',
    requireInteraction: critical,
    vibrate: critical ? [350, 120, 350, 120, 500] : [180, 90, 180],
    renotify: false
  };
  if (typeof payload.image === 'string' && payload.image) {
    try {
      const imageUrl = new URL(payload.image, self.registration.scope);
      if (imageUrl.origin === self.location.origin && /^https?:$/.test(imageUrl.protocol)) {
        options.image = imageUrl.href;
      }
    } catch (error) {
      console.warn('Push notification image URL is invalid.', error);
    }
  }

  const notifyOpenPages = Number.isSafeInteger(notificationId) && notificationId > 0
    ? self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
      clients.forEach((client) => client.postMessage({ type: 'daguitan:push', notificationId }));
    })
    : Promise.resolve();

  event.waitUntil(Promise.all([
    self.registration.showNotification(title, options),
    notifyOpenPages
  ]));
});
```

### Expected System Behavior

When a push event reached the service worker, it displayed a notification using the supplied content or the available fallback text.

## A.12 API Communication and Database Operations

### Purpose of the Source Code

The ingestion process received sensor readings and prepared them for storage and synchronization.

### Brief Explanation of How It Worked

The ESP32 sent an HTTP POST through the ingest proxy. The API accepted POST or PUT requests for ingestion and passed the input to the monitor model, which authenticated the request and checked the reading identifier. A new record stored the level in meters and, where the schema supported it, also stored centimeters. [Ingest proxy](../daguitan/ingest.php) · [API input validation](../application/models/Monitor_model.php#L820-L855)

The proxy targeted a fixed local application path that differed from the repository folder name. End-to-end delivery depended on the deployment serving the ingest route at that path. The proxy returned a 502 response when it could not obtain an upstream HTTP status. [Proxy destination and response handling](../daguitan/ingest.php#L8-L44)

### Source File Location and Line Numbers

1. [application/controllers/Api.php, lines 386–395](../application/controllers/Api.php#L386-L395)
2. [application/models/Monitor_model.php, lines 902–947](../application/models/Monitor_model.php#L902-L947)

### Relevant Source Code

**Listing 1**

```php
		if ( ! in_array($this->input->method(TRUE), array('POST', 'PUT'), TRUE))
		{
			return $this->json(array('ok' => FALSE, 'error' => 'method_not_allowed'), 405);
		}

		$this->load->model('Monitor_model');
		$input = $this->collect_input();
		$result = $this->Monitor_model->ingest($input);
		$code = isset($result['code']) ? (int) $result['code'] : 200;
		unset($result['code']);
```

**Listing 2**

```php
		$uid = isset($input['record_uid']) ? trim((string) $input['record_uid']) : '';
		if ( ! preg_match('/^[a-zA-Z0-9._-]{8,36}$/', $uid))
		{
			return array('ok' => FALSE, 'error' => 'invalid_record_uid', 'code' => 400);
		}

		$existing = $this->db->where('record_uid', $uid)->get('water_readings')->row_array();
		if ($existing)
		{
			return $this->duplicate_reading_response($uid);
		}

		$previous_reading = $this->latest_reading();
		$previous_warning_level = $previous_reading
			? $this->classify_warning($this->reading_level_cm($previous_reading))['level']
			: 'unknown';

		$reading_data = array(
			'record_uid'       => $uid,
			'water_level_m'    => round($level_cm / 100, 3),
			'distance_cm'      => $distance_cm,
			'sensor_height_cm' => $sensor_height_cm,
			'received_at'      => $received_at,
			'sync_status'      => 'pending',
		);
		if ($this->db->field_exists('water_level_cm', 'water_readings'))
		{
			$reading_data['water_level_cm'] = round($level_cm, 2);
		}
		$ok = $this->db->insert('water_readings', $reading_data);

		if ( ! $ok)
		{
			$db_error = $this->db->error();
			if (isset($db_error['code']) && (int) $db_error['code'] === 1062)
			{
				$existing = $this->db->where('record_uid', $uid)->get('water_readings')->row_array();
				if ($existing)
				{
					return $this->duplicate_reading_response($uid);
				}
			}
			return array('ok' => FALSE, 'error' => 'write_failed', 'code' => 500);
		}

		$sync = $this->Sync_model->try_auto_copy_now(FALSE);
```

### Expected System Behavior

A new valid reading was stored locally with pending synchronization status, and the system attempted automatic synchronization after insertion. A previously recorded identifier returned the duplicate-reading response. Off-site replication depended on the configured cloud connection. [Synchronization model](../application/models/Sync_model.php)

## A.13 Sensor Reading Validation and Error Handling

### Purpose of the Source Code

Firmware validation reduced the chance that an isolated measurement spike would affect monitoring or warning decisions.

### Brief Explanation of How It Worked

The firmware immediately accepted changes of 10 cm or less relative to the last accepted level. A larger change required three similar readings, checked against the pending level with a tolerance of 2 cm. A dissimilar reading restarted confirmation, and an echo timeout was handled by the measurement routine in A.5. [Validation constants](../arduino/esp_code/esp_code.ino#L156-L169)

### Source File Location and Line Numbers

1. [arduino/esp_code/esp_code.ino, lines 465–486](../arduino/esp_code/esp_code.ino#L465-L486)
2. [arduino/esp_code/esp_code.ino, lines 493–552](../arduino/esp_code/esp_code.ino#L493-L552)

### Relevant Source Code

**Listing 1**

```cpp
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
```

**Listing 2**

```cpp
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
```

### Expected System Behavior

A change within tolerance passed immediately. A sudden change remained pending until enough similar readings confirmed it.

## A.14 Wi-Fi Connectivity and Automatic Reconnection

### Purpose of the Source Code

The reconnection routine helped restore communication after a Wi-Fi interruption.

### Brief Explanation of How It Worked

The ESP32 checked its Wi-Fi association during the main loop. When disconnected, it initiated association without waiting for it to finish and used a five-second interval between attempts. This interval controlled retries rather than the time needed to reconnect. [Retry interval](../arduino/esp_code/esp_code.ino#L186-L187)

### Source File Location and Line Numbers

[arduino/esp_code/esp_code.ino, lines 351–367](../arduino/esp_code/esp_code.ino#L351-L367)

### Relevant Source Code

```cpp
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
```

### Expected System Behavior

When the device detected a disconnection, it attempted to reconnect when the retry interval allowed.

## A.15 Offline Data Buffering and Automatic Retransmission

### Purpose of the Source Code

Temporary buffering allowed accepted readings to await transmission during a network interruption.

### Brief Explanation of How It Worked

The ESP32 held up to 24 readings in memory and discarded the oldest queued entry when the queue was full. The firmware attempted one queued record per transmission cycle when connected. It removed the entry after an HTTP 2xx response and retained the same identifier for retry otherwise. [Queue capacity](../arduino/esp_code/esp_code.ino#L194-L196) · [HTTP success condition](../arduino/esp_code/esp_code.ino#L727-L732)

### Source File Location and Line Numbers

1. [arduino/esp_code/esp_code.ino, lines 744–768](../arduino/esp_code/esp_code.ino#L744-L768)
2. [arduino/esp_code/esp_code.ino, lines 804–820](../arduino/esp_code/esp_code.ino#L804-L820)

### Relevant Source Code

**Listing 1**

```cpp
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
```

**Listing 2**

```cpp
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
```

### Expected System Behavior

Queued entries could be retried after connectivity returned while the ESP32 remained powered. The in-memory queue did not persist across a restart.

## A.16 Device Health and Connectivity Monitoring

### Purpose of the Source Code

Station health indicators helped readers judge whether the displayed information was current and usable.

### Brief Explanation of How It Worked

The backend compared the latest packet age with the configured offline interval, whose fallback was 90 seconds. The status reflected packet recency and whether the latest packet contained a usable measurement.

### Source File Location and Line Numbers

[application/models/Monitor_model.php, lines 130–152](../application/models/Monitor_model.php#L130-L152)

### Relevant Source Code

```php
	public function station_health()
	{
		$current = $this->latest_reading();
		$received = isset($current['received_at']) ? (int) $current['received_at'] : 0;
		$age = $received > 0 ? time() - $received : PHP_INT_MAX;
		$online = $received > 0 && $age <= (int) $this->cfg('monitor_offline_after', 90);

		if ($online && $this->reading_level_cm($current) !== NULL)
		{
			return array('status' => 'online', 'label' => 'Monitoring station online', 'detail' => 'Latest sensor data is available.');
		}

		if ($received > 0)
		{
			if ($this->reading_level_cm($current) === NULL)
			{
				return array('status' => 'invalid', 'label' => 'Invalid sensor measurement', 'detail' => 'No flood alert classification is available for the latest packet.');
			}
			return array('status' => 'offline', 'label' => 'Monitoring station offline', 'detail' => 'Sign-in is available while the station reconnects.');
		}

		return array('status' => 'waiting', 'label' => 'Monitoring station waiting', 'detail' => 'No sensor reading has been received yet.');
	}
```

### Expected System Behavior

The station was reported as online, invalid, offline, or waiting based on the last packet, its age, and whether it contained a usable measurement.

## A.17 Flood Alert Generation and Management

### Purpose of the Source Code

The alert workflow recorded flood warnings and supported administrative acknowledgement.

### Brief Explanation of How It Worked

The model used online telemetry classified as Green, Yellow, or Red to generate a flood alert. It suppressed a repeat active alert with the same title within one hour unless the input showed a recognized level transition. The model invoked the notification workflow after obtaining a new alert ID. [Alert eligibility](../application/models/Admin_portal_model.php#L691-L706) · [Notification handoff](../application/models/Admin_portal_model.php#L754-L778)

### Source File Location and Line Numbers

1. [application/models/Admin_portal_model.php, lines 722–755](../application/models/Admin_portal_model.php#L722-L755)
2. [application/models/Admin_portal_model.php, lines 817–828](../application/models/Admin_portal_model.php#L817-L828)

### Relevant Source Code

**Listing 1**

```php
		$protocol = $protocols[$monitor['warning_level']];
		$level_cm = isset($monitor['water_level_cm']) ? (float) $monitor['water_level_cm'] : NULL;
		$is_level_transition = $previous_warning_level !== NULL
			&& $previous_warning_level !== $monitor['warning_level']
			&& in_array($previous_warning_level, array('normal', 'green', 'yellow', 'red'), TRUE);
		$this->insert_alert_if_new($monitor['warning_level'], $level_cm, $protocol['title'], $protocol['body'], 3600, $is_level_transition);
	}

	protected function insert_alert_if_new($level, $water_level_cm, $title, $body, $window_seconds, $force_transition = FALSE)
	{
		$since = time() - (int) $window_seconds;
		$exists = $this->db
			->where('title', $title)
			->where('status', 'active')
			->where('triggered_at >=', date('Y-m-d H:i:s', $since))
			->count_all_results('flood_alerts');
		if ($exists > 0 && ! $force_transition)
		{
			return;
		}
		$alert_data = array(
			'water_level_m' => round((float) $water_level_cm / 100, 3),
			'warning_level' => in_array($level, array('green', 'yellow', 'red'), TRUE) ? $level : 'yellow',
			'title'         => $title,
			'body'          => $body,
			'triggered_at'  => date('Y-m-d H:i:s'),
			'status'        => 'active',
		);
		if ($this->db->field_exists('water_level_cm', 'flood_alerts'))
		{
			$alert_data['water_level_cm'] = round((float) $water_level_cm, 2);
		}
		$this->db->insert('flood_alerts', $alert_data);
		$alert_id = (int) $this->db->insert_id();
```

**Listing 2**

```php
	public function acknowledge_alert($id, $admin_username)
	{
		if ( ! $this->db->table_exists('flood_alerts'))
		{
			return FALSE;
		}
		return $this->db->where('id', (int) $id)->update('flood_alerts', array(
			'status'          => 'acknowledged',
			'acknowledged_at' => date('Y-m-d H:i:s'),
			'acknowledged_by' => $admin_username,
		));
	}
```

### Expected System Behavior

The workflow recorded qualifying warnings and suppressed repeat active alerts within the configured window, with an exception for recognized transitions. Acknowledgement recorded the administrator and time.

## A.18 User Authentication and Role-Based Access Control

### Purpose of the Source Code

Authentication and role checks protected the functions reserved for administrators and residents.

### Brief Explanation of How It Worked

The authentication model verified the submitted password against the stored hash and removed the hash from the returned user record. Separate controller checks restricted the administrator and resident portals to their respective session roles.

### Source File Location and Line Numbers

1. [application/models/Auth_model.php, lines 161–174](../application/models/Auth_model.php#L161-L174)
2. [application/controllers/Admin.php, lines 2704–2711](../application/controllers/Admin.php#L2704-L2711)
3. [application/controllers/Portal.php, lines 7–21](../application/controllers/Portal.php#L7-L21)

### Relevant Source Code

**Listing 1**

```php
	public function verify($login, $password)
	{
		$user = $this->find_by_login($login);
		if ( ! $user || empty($user['password_hash']))
		{
			return NULL;
		}
		if ( ! password_verify($password, $user['password_hash']))
		{
			return NULL;
		}
		unset($user['password_hash']);
		return $user;
	}
```

**Listing 2**

```php
	protected function require_admin()
	{
		if ($this->session->userdata('auth_role') !== 'admin')
		{
			redirect('admin');
			exit;
		}
	}
```

**Listing 3**

```php
	public function __construct()
	{
		parent::__construct();
		$this->load->helper('url');
		$this->load->helper('auth_session');
		if ( ! maintain_resident_session($this))
		{
			redirect('login');
			return;
		}
		if ($this->session->userdata('auth_role') !== 'user')
		{
			redirect('login');
		}
	}
```

### Expected System Behavior

An invalid password failed verification. The portal guards redirected users whose sessions did not have the required role.

## A.19 Real-Time Dashboard Data Updates

### Purpose of the Source Code

Periodic updates kept the dashboard informed of recent station readings and warning levels.

### Brief Explanation of How It Worked

The administration dashboard polled a status endpoint at the configured interval, with a five-second fallback. A request guard prevented overlap, and the response updated the display. [Request completion](../assets/js/admin-portal.js#L738-L741)

### Source File Location and Line Numbers

1. [assets/js/admin-portal.js, lines 559–592](../assets/js/admin-portal.js#L559-L592)
2. [assets/js/admin-portal.js, lines 901–904](../assets/js/admin-portal.js#L901-L904)

### Relevant Source Code

**Listing 1**

```javascript
  var statusRequestInFlight = false;
  function poll() {
    if (!cfg.statusUrl || statusRequestInFlight) return;
    statusRequestInFlight = true;
    fetch(cfg.statusUrl, { credentials: 'same-origin' })
      .then(function (r) {
        if (!r.ok) throw new Error('Monitor service returned HTTP ' + r.status);
        return r.json();
      })
      .then(function (data) {
        if (!data || !data.monitor) {
          if (window.DaguitanAlertSound) window.DaguitanAlertSound.update(null, false);
          return;
        }
        var m = data.monitor;
        if (window.DaguitanAlertSound) {
          window.DaguitanAlertSound.update(m, navigator.onLine && m.sensor_status === 'online');
        }
        updateFreshness(m);
        updateThreshold(m);
        var banner = document.getElementById('adminLiveAlertBanner');
        if (banner) {
          var hasCurrentReading = m.water_level_cm != null && Number.isFinite(Number(m.water_level_cm));
          banner.className = 'admin-live-alert-banner admin-live-alert-banner--' + (hasCurrentReading ? m.warning_level : (m.sensor_status === 'waiting' ? 'waiting' : 'unavailable'))
            + (m.sensor_status === 'online' ? '' : ' is-historical');
          setText('admPrimaryAlertLevel', hasCurrentReading ? m.warning_label : (m.sensor_status === 'waiting' ? 'Awaiting telemetry' : 'Alert level unavailable'));
          setText('admPrimaryAlertData', hasCurrentReading
            ? Number(m.water_level_cm).toFixed(2) + ' cm' + (m.sensor_status === 'online' ? '' : ' · historical, not live')
            : (m.sensor_status === 'waiting' ? 'Awaiting sensor data' : 'No valid sensor reading is available'));
          var segments = banner.querySelectorAll('.admin-live-alert-track__segment');
          segments.forEach(function (segment) {
            segment.classList.toggle('is-active', Boolean(hasCurrentReading && segment.getAttribute('data-level') === m.warning_level));
          });
        }
```

**Listing 2**

```javascript
  if (cfg.statusUrl) {
    poll();
    setInterval(poll, cfg.pollMs || 5000);
  }
```

### Expected System Behavior

The browser refreshed the dashboard from the status endpoint at intervals. When the station was offline, retained values were identified as historical.

## A.20 Historical Data Visualization

### Purpose of the Source Code

Historical charts helped administrators interpret changes in water level over a selected period.

### Brief Explanation of How It Worked

The model grouped stored readings into time intervals and calculated interval averages, minima, maxima, and counts. The chart styled consecutive segments by direction and broke the line when the gap exceeded 1.8 times the expected interval.

### Source File Location and Line Numbers

1. [application/models/Admin_portal_model.php, lines 375–383](../application/models/Admin_portal_model.php#L375-L383)
2. [assets/js/admin-analytics.js, lines 333–352](../assets/js/admin-analytics.js#L333-L352)
3. [assets/js/admin-analytics.js, lines 446–454](../assets/js/admin-analytics.js#L446-L454)

### Relevant Source Code

**Listing 1**

```php
			$level_cm_sql = $this->water_level_cm_sql_expression();
			$query = $this->db->query(
				'SELECT FLOOR((received_at - ?) / ?) AS bucket, '
				. 'AVG(' . $level_cm_sql . ') AS avg_level_cm, MIN(' . $level_cm_sql . ') AS min_level_cm, '
				. 'MAX(' . $level_cm_sql . ') AS max_level_cm, COUNT(*) AS readings '
				. 'FROM water_readings WHERE received_at >= ? AND received_at <= ? '
				. 'GROUP BY bucket ORDER BY bucket ASC',
				array($start_ts, $step, $start_ts, $end_ts)
			);
```

**Listing 2**

```javascript
    var segments = [];
    var segment = [];
    var previousTs = null;
    valid.forEach(function (point) {
      var ts = Number(point.ts);
      var gap = previousTs !== null && ts - previousTs > Number(data.step_seconds || 3600) * 1.8;
      if (gap && segment.length) {
        segments.push(segment);
        segment = [];
      }
      segment.push(point);
      previousTs = ts;
    });
    if (segment.length) segments.push(segment);
    var changes = new Map();
    segments.forEach(function (items) {
      items.forEach(function (point, index) {
        changes.set(point, waterChange(Number(point[field]), items[index - 1]));
      });
    });
```

**Listing 3**

```javascript
    segments.forEach(function (items) {
      items.slice(1).forEach(function (point, index) {
        var previous = items[index];
        svgElement('path', {
          d: 'M' + x(previous.ts) + ' ' + y(previous[field]) + ' L' + x(point.ts) + ' ' + y(point[field]),
          class: 'analytics-water-line is-' + changes.get(point).direction
        }, svg);
      });
    });
```

### Expected System Behavior

Recorded interval averages appeared as connected segments where observations were sufficiently close in time. Longer gaps appeared as breaks in the line.

## A.21 Weather Information Integration

### Purpose of the Source Code

Weather integration provided supplementary conditions alongside the station readings.

### Brief Explanation of How It Worked

The backend obtained supplementary weather data from Open-Meteo and used cached or default values when necessary. Weather data did not enter the water-level warning classifier or the time-to-threshold calculation. [Warning classification and estimate](../application/models/Monitor_model.php#L41-L85)

### Source File Location and Line Numbers

[application/models/Monitor_model.php, lines 159–191](../application/models/Monitor_model.php#L159-L191)

### Relevant Source Code

```php
	public function get_weather($refresh = FALSE)
	{
		$cached = $this->read_weather_cache();
		$ttl = (int) $this->cfg('weather_cache_ttl', 1800);
		$cached_wx = ($cached !== NULL) ? $cached['weather'] : NULL;
		$fresh = $cached !== NULL && (time() - (int) $cached['fetched_at']) < $ttl;
		$has_forecast = is_array($cached_wx) && ! empty($cached_wx['forecast']);
		if ($fresh && $has_forecast && ! $refresh)
		{
			return $this->weather_with_freshness($cached_wx, $cached['fetched_at']);
		}

		$last_attempt = ($cached !== NULL) ? (int) $cached['attempted_at'] : 0;
		if ($refresh && ($last_attempt <= 0 || time() - $last_attempt >= 300))
		{
			$live = $this->fetch_open_meteo_weather();
			if ($live !== NULL)
			{
				$this->write_weather_cache($live);
				return $this->weather_with_freshness($live, time());
			}

			$this->record_weather_refresh_attempt(time());
			log_message('error', 'Open-Meteo weather refresh failed; cached weather will be used until the next retry.');
		}

		if ($cached_wx !== NULL)
		{
			return $this->weather_with_freshness($cached_wx, $cached['fetched_at']);
		}

		return $this->weather_with_freshness($this->default_weather(), 0);
	}
```

### Expected System Behavior

A successful refresh supplied updated weather information. When refresh data was unavailable, the system used cached information or default values.

## A.22 Announcement and Advisory Management

### Purpose of the Source Code

The publication workflow allowed administrators to control which advisories were made available to residents.

### Brief Explanation of How It Worked

The model updated an advisory's publication flag. On publication, it invoked the notification workflow. It requested push delivery for eligible advisories without a recorded send and stored the send flag when the workflow reported success.

### Source File Location and Line Numbers

[application/models/Admin_portal_model.php, lines 1028–1049](../application/models/Admin_portal_model.php#L1028-L1049)

### Relevant Source Code

```php
		$is_urgent = in_array(isset($existing['level']) ? $existing['level'] : 'info', array('green', 'yellow', 'red'), TRUE);
		$should_send_push = $publish && ($send_push || $is_urgent) && empty($existing['push_sent']);
		$update = array('is_published' => $publish ? 1 : 0);
		$ok = $this->db->where('id', (int) $id)->update('announcements', $update);
		if ($ok && $publish)
		{
			$row = $this->get_announcement((int) $id);
			if ($row)
			{
				$this->load->model('Notification_model');
				$delivered = $this->Notification_model->on_announcement_published($row, $should_send_push);
				if ($should_send_push && $delivered)
				{
					$flagged = $this->db->where('id', (int) $id)->update('announcements', array('push_sent' => 1));
					if ( ! $flagged)
					{
						log_message('error', 'Could not record push delivery for announcement ' . (int) $id . '.');
					}
				}
			}
		}
		return $ok;
```

### Expected System Behavior

Publishing made an advisory available and invoked the notification workflow. Unpublishing cleared the publication flag. A recorded push delivery reduced repeated sends.

## A.23 Progressive Web Application and Offline Accessibility

### Purpose of the Source Code

The offline guide kept essential preparedness information accessible during a connectivity interruption.

### Brief Explanation of How It Worked

The service worker cached the static emergency guide and selected application assets during installation. When a navigation request failed, it served the cached guide if available. Its navigation cache was limited to the guide, keeping authenticated portal responses and live readings outside the offline page cache.

### Source File Location and Line Numbers

1. [sw.js, lines 1–18](../sw.js#L1-L18)
2. [sw.js, lines 120–148](../sw.js#L120-L148)

### Relevant Source Code

**Listing 1**

```javascript
/* Cache the static emergency guide; never store authenticated portal pages or live readings. */
const CACHE_NAME = 'daguitan-flood-monitor-v14';
const PRECACHE = [
  './manifest.webmanifest',
  './assets/css/landing.css',
  './assets/js/landing.js',
  './assets/icons/pwa-icon-192.png',
  './assets/icons/pwa-icon-512.png',
  './offline-guide.html'
];
const OFFLINE_GUIDE_URL = new URL('./offline-guide.html', self.registration.scope).href;
const CACHEABLE_PAGES = new Set([OFFLINE_GUIDE_URL]);

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
  );
});
```

**Listing 2**

```javascript
self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;

  const isPage = event.request.mode === 'navigate'
    || (event.request.headers.get('accept') || '').includes('text/html');

  if (isPage) {
    event.respondWith(
      fetch(event.request)
        .then((response) => {
          if (CACHEABLE_PAGES.has(event.request.url) && response && response.status === 200 && response.type === 'basic') {
            const clone = response.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(event.request, clone));
          }
          return response;
        })
        .catch(async () => {
          const cachedPage = CACHEABLE_PAGES.has(event.request.url)
            ? await caches.match(event.request)
            : null;
          const guide = cachedPage || await caches.match(OFFLINE_GUIDE_URL);
          return guide || new Response('The offline emergency guide is not available on this device yet. Open it once while connected.', {
            status: 503,
            headers: { 'Content-Type': 'text/plain; charset=utf-8' }
          });
        })
    );
    return;
  }
```

### Expected System Behavior

When an online navigation failed and the guide had already been cached, the browser could display the saved guide. If it was unavailable, the service worker returned an availability message.

## A.24 Evacuation Center and Hazard Information Management

### Purpose of the Source Code

The evacuation and hazard features supported access to local preparedness information and maintained usable map records.

### Brief Explanation of How It Worked

The resident portal selected active evacuation centers and prepared directions from stored coordinates. The hazard model validated barangay and hazard-type selections and checked coordinate ranges before storing hazard locations.

### Source File Location and Line Numbers

1. [application/controllers/Portal.php, lines 759–772](../application/controllers/Portal.php#L759-L772)
2. [application/models/Hazard_model.php, lines 137–154](../application/models/Hazard_model.php#L137-L154)

### Relevant Source Code

**Listing 1**

```php
		$centers = array();
		foreach ($this->Evacuation_center_model->all() as $center)
		{
			if (empty($center['active'])) continue;
			$center['image_url'] = (isset($center['image']) && is_string($center['image'])
				&& preg_match('/^[a-f0-9]{32}\.(jpg|jpeg|png|webp)$/', $center['image']))
				? site_url('evacuation-center-image/' . $center['image'])
				: '';
			$phone = isset($center['phone']) ? preg_replace('/[^0-9+]/', '', (string) $center['phone']) : '';
			$center['phone_link'] = ($phone !== '') ? 'tel:' . $phone : '';
			$center['maps'] = 'https://www.google.com/maps/dir/?api=1&destination='
				. rawurlencode($center['latitude'] . ',' . $center['longitude']);
			$centers[] = $center;
		}
```

**Listing 2**

```php
		if ( ! isset($barangays[$barangay]))
		{
			return array('ok' => FALSE, 'error' => 'Choose one of the listed Dulag barangays.');
		}
		if (strlen($description) > 220)
		{
			return array('ok' => FALSE, 'error' => 'The description must be 220 characters or fewer.');
		}
		if ( ! isset($types[$type]))
		{
			return array('ok' => FALSE, 'error' => 'Choose a valid hazard type.');
		}
		if ( ! is_numeric($latitude) || ! is_numeric($longitude)
			|| (float) $latitude < 9 || (float) $latitude > 12
			|| (float) $longitude < 123 || (float) $longitude > 127)
		{
			return array('ok' => FALSE, 'error' => 'Choose a valid map location in the Dulag area.');
		}
```

### Expected System Behavior

Residents received directions for active centers. The hazard model rejected entries with invalid selections or coordinates outside the accepted ranges.

## A.25 Report Generation and Data Export

### Purpose of the Source Code

Report export made administrative records available for review outside the portal.

### Brief Explanation of How It Worked

The administrator export routine generated CSV from report rows in a temporary stream and returned it as a private, non-cacheable attachment. A separate [PDF export action](../application/controllers/Admin.php#L2473) was also implemented.

### Source File Location and Line Numbers

[application/controllers/Admin.php, lines 2546–2576](../application/controllers/Admin.php#L2546-L2576)

### Relevant Source Code

```php
	protected function report_csv_download($filename, $columns, $rows)
	{
		if ( ! preg_match('/^[a-z0-9][a-z0-9._-]*\.csv$/', $filename))
		{
			throw new InvalidArgumentException('The report filename is not valid.');
		}
		$stream = fopen('php://temp/maxmemory:1048576', 'w+b');
		if ($stream === FALSE)
		{
			throw new RuntimeException('The CSV report could not be opened for writing.');
		}
		$this->write_report_csv_row($stream, $columns);
		foreach ($rows as $row)
		{
			$this->write_report_csv_row($stream, $row);
		}
		rewind($stream);
		$csv = stream_get_contents($stream);
		fclose($stream);
		if ($csv === FALSE)
		{
			throw new RuntimeException('The CSV report could not be read after generation.');
		}

		$this->output
			->set_header('Content-Type: text/csv; charset=utf-8')
			->set_header('Content-Disposition: attachment; filename="' . $filename . '"')
			->set_header('Cache-Control: private, no-store, max-age=0')
			->set_header('X-Content-Type-Options: nosniff')
			->set_output($csv);
	}
```

### Expected System Behavior

The CSV routine generated a downloadable attachment from report data. The separate PDF action supported export in a document format.

## A.26 Database Validation and Duplicate Record Prevention

### Purpose of the Source Code

Input checks and unique reading identifiers supported the accuracy of stored sensor records.

### Brief Explanation of How It Worked

The ingestion model checked supplied measurement values for numeric type, finiteness, and accepted range. The local schema enforced a unique record identifier, and the cloud schema defined the same constraint. A.12 showed how ingestion handled repeated submissions. [Cloud schema](../database/hybrid_sync.sql#L40-L43)

### Source File Location and Line Numbers

1. [application/models/Monitor_model.php, lines 838–855](../application/models/Monitor_model.php#L838-L855)
2. [database/mdrrmo_dulag.sql, lines 78–81](../database/mdrrmo_dulag.sql#L78-L81)

### Relevant Source Code

**Listing 1**

```php
		$sensor_height_cm = isset($input['sensor_height_cm']) && $input['sensor_height_cm'] !== ''
			? $input['sensor_height_cm']
			: $this->cfg('monitor_sensor_height_cm', 400);
		if ( ! is_numeric($sensor_height_cm) || ! is_finite((float) $sensor_height_cm) || (float) $sensor_height_cm <= 0 || (float) $sensor_height_cm > 2000)
		{
			return array('ok' => FALSE, 'error' => 'invalid_sensor_height', 'code' => 400);
		}
		$sensor_height_cm = (float) $sensor_height_cm;

		$distance_cm = NULL;
		if (isset($input['distance_cm']) && $input['distance_cm'] !== '')
		{
			if ( ! is_numeric($input['distance_cm']) || ! is_finite((float) $input['distance_cm']) || (float) $input['distance_cm'] < 0 || (float) $input['distance_cm'] > 2000)
			{
				return array('ok' => FALSE, 'error' => 'invalid_distance', 'code' => 400);
			}
			$distance_cm = (float) $input['distance_cm'];
		}
```

**Listing 2**

```sql
	PRIMARY KEY (`id`),
	UNIQUE KEY `uk_water_readings_uid` (`record_uid`),
	KEY `idx_water_readings_received_at` (`received_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Expected System Behavior

Invalid measurement values were rejected. The database enforced a unique reading identifier, which prevented multiple rows from using the same identifier.

## A.27 Multilingual Interface Implementation

### Purpose of the Source Code

The language selector improved access for readers who preferred English, Tagalog, or Waray-Waray.

### Brief Explanation of How It Worked

The language selector supported English, Tagalog, and Waray-Waray. The selected language updated the document language attribute and translated the interface. The selector supported keyboard operation and saved the preference when browser storage was available.

### Source File Location and Line Numbers

1. [assets/js/home-language.js, lines 1380–1400](../assets/js/home-language.js#L1380-L1400)
2. [assets/js/home-language.js, lines 1413–1425](../assets/js/home-language.js#L1413-L1425)

### Relevant Source Code

**Listing 1**

```javascript
  function setLanguage(nextLanguage, announce) {
    if (!isSupported(nextLanguage)) return;
    language = nextLanguage;
    document.documentElement.lang = language;
    document.documentElement.dataset.homeLanguage = language;
    updatePickerState();
    translateSubtree(document.head);
    translateSubtree(document.body);
    window.dispatchEvent(new CustomEvent("daguitan-language-change", { detail: { language } }));

    if (announce) {
      try {
        window.localStorage.setItem(storageKey, language);
        setStatus(translated(`Language set to ${languageName(language)}.`, language));
      } catch (error) {
        console.warn("The homepage language preference could not be saved.", error);
        setStatus(translated("Language changed for this visit only because browser storage is unavailable.", language));
      }

    }
  }
```

**Listing 2**

```javascript
    trigger.addEventListener("keydown", (event) => {
      if (!["ArrowDown", "ArrowUp", "Enter", " "].includes(event.key)) return;
      event.preventDefault();
      if (menu.hidden) openPicker(picker);
      else closePicker(picker, false);
    });

    options.forEach((option) => {
      option.addEventListener("click", () => {
        setLanguage(option.dataset.homeLanguageOption, true);
        closePicker(picker, true);
      });
    });
```

### Expected System Behavior

Selecting a supported language updated the displayed text and the document language. Where browser storage was available, the preference was saved for later visits.

## A.28 Community Reporting and Emergency Information

### Purpose of the Source Code

Community reporting gave residents a way to submit local observations for administrative review.

### Brief Explanation of How It Worked

The portal submitted residents' reports to the community reporting model and invoked the notification workflow after a successful submission. The reporting page also directed residents in immediate danger to official instructions and local responders.

### Source File Location and Line Numbers

1. [application/controllers/Portal.php, lines 314–340](../application/controllers/Portal.php#L314-L340)
2. [application/views/dash/community_reports.php, lines 59–62](../application/views/dash/community_reports.php#L59-L62)

### Relevant Source Code

**Listing 1**

```php
				if ($error === '')
				{
					$result = $this->Community_report_model->create($user_id, $this->input->post(NULL, TRUE), $photo);
					if (empty($result['ok']))
					{
						if (is_array($photo) && ! empty($photo['full_path']) && is_file($photo['full_path']))
						{
							unlink($photo['full_path']);
						}
						$error = isset($result['error']) ? $result['error'] : 'Could not submit the report.';
					}
					else
					{
						$report = $this->Community_report_model->find((int) $result['id']);
						if ($report)
						{
							$this->load->model('Notification_model');
							$this->Notification_model->on_community_report_submitted(
								$report,
								(string) $this->session->userdata('auth_name')
							);
						}
						$this->session->set_flashdata('report_notice', 'Your report was submitted. Its status is now Received.');
						redirect('portal/reports');
						return;
					}
				}
```

**Listing 2**

```html
			<div class="community-report-emergency" role="note">
				<strong>Not an emergency service</strong>
				<span>Reports are reviewed by MDRRMO and may not receive an immediate response. If anyone is in immediate danger, do not wait for this form—follow official emergency instructions and contact local responders directly.</span>
			</div>
```

### Expected System Behavior

A successfully submitted report was marked Received and passed to the notification workflow when its record could be retrieved. Emergency guidance directed residents in immediate danger to local responders.
