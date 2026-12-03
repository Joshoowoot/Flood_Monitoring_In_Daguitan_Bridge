<?php
defined('BASEPATH') OR exit('No direct script access allowed');

function flood_warning_thresholds_cm($values = array())
{
	$thresholds = array(
		'white' => 13.44,
		'green' => 24.12,
		'yellow' => 35.26,
		'red' => 42.50,
	);
	foreach ($thresholds as $level => $default)
	{
		$key = 'monitor_threshold_' . $level . '_cm';
		if (isset($values[$key]) && is_numeric($values[$key]) && is_finite((float) $values[$key]))
		{
			$thresholds[$level] = (float) $values[$key];
		}
	}

	if ($thresholds['white'] < 0
		|| $thresholds['green'] <= $thresholds['white']
		|| $thresholds['yellow'] <= $thresholds['green']
		|| $thresholds['red'] <= $thresholds['yellow'])
	{
		return array('white' => 13.44, 'green' => 24.12, 'yellow' => 35.26, 'red' => 42.50);
	}

	return $thresholds;
}

function flood_warning_classify_cm($level_cm, $thresholds)
{
	if ($level_cm === NULL || ! is_numeric($level_cm) || ! is_finite((float) $level_cm) || (float) $level_cm < 0)
	{
		return array('internal' => 'unavailable', 'level' => 'unavailable', 'label' => 'Alert level unavailable', 'number' => NULL);
	}

	$level_cm = (float) $level_cm;
	if ($level_cm >= $thresholds['red'])
	{
		return array('internal' => 'red', 'level' => 'red', 'label' => 'Alert Level 3 · Red Warning', 'number' => 3);
	}
	if ($level_cm >= $thresholds['yellow'])
	{
		return array('internal' => 'yellow', 'level' => 'yellow', 'label' => 'Alert Level 2 · Yellow Warning', 'number' => 2);
	}
	if ($level_cm >= $thresholds['green'])
	{
		return array('internal' => 'green', 'level' => 'green', 'label' => 'Alert Level 1 · Green Warning', 'number' => 1);
	}
	if ($level_cm >= $thresholds['white'])
	{
		return array('internal' => 'white', 'level' => 'below_alert_1', 'label' => 'Below Alert Level 1', 'number' => NULL);
	}

	return array('internal' => 'below_white', 'level' => 'below_alert_1', 'label' => 'Below Alert Level 1', 'number' => NULL);
}
