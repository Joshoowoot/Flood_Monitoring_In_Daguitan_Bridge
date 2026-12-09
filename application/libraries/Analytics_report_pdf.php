<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . DIRECTORY_SEPARATOR . 'Report_pdf_base.php';

class Analytics_report_pdf extends Report_pdf_base
{
	protected $rows_per_page = 7;
	protected $row_height = 44;

	public function render($summary, $monitor, $readings, $alerts, $options = array())
	{
		$logos = $this->load_report_logos();
		$options['logos'] = $logos;
		$reading_pages = empty($readings) ? array(array()) : array_chunk($readings, $this->rows_per_page);
		$alert_rows = isset($alerts['all']) && is_array($alerts['all']) ? $alerts['all'] : array();
		$alert_pages = empty($alert_rows) ? array(array()) : array_chunk($alert_rows, $this->rows_per_page);
		$page_count = 1 + count($reading_pages) + count($alert_pages);
		$pages = array($this->render_summary_page($summary, $monitor, $alert_rows, $options, $page_count));

		$page_number = 2;
		foreach ($reading_pages as $page_rows)
		{
			$pages[] = $this->render_reading_page($page_rows, $page_number++, $page_count, $summary, $options);
		}
		foreach ($alert_pages as $page_rows)
		{
			$pages[] = $this->render_alert_page($page_rows, $page_number++, $page_count, $summary, $options);
		}

		return $this->assemble_pdf($pages, $logos);
	}

	protected function render_summary_page($summary, $monitor, $alerts, $options, $page_count)
	{
		$content = "q\n";
		$content .= $this->render_letterhead($options['logos'], 'Daguitan Bridge Flood Monitoring Station');
		$content .= $this->render_document_metadata(
			'FLOOD MONITORING OPERATIONS REPORT',
			'Analytics snapshot of recorded station readings and recent alert events. Verify source records before official use.',
			$this->option($options, 'reporting_period', 'Last 30 days'),
			$options
		);

		$level = isset($monitor['water_level_cm']) && is_numeric($monitor['water_level_cm'])
			&& is_finite((float) $monitor['water_level_cm']) && (float) $monitor['water_level_cm'] >= 0
			? number_format((float) $monitor['water_level_cm'], 2) . ' cm'
			: 'Unavailable';
		$warning = isset($monitor['warning_label']) ? $monitor['warning_label'] : 'Unavailable';
		if (isset($monitor['warning_level']) && $monitor['warning_level'] === 'below_alert_1')
		{
			$warning = 'Below Alert Level 1';
		}
		$active_alert_count = 0;
		foreach ($alerts as $alert)
		{
			if (isset($alert['status']) && $alert['status'] === 'active')
			{
				$active_alert_count++;
			}
		}
		$metrics = array(
			array('Latest available level', $level),
			array('Readings · last 30 days', number_format(isset($summary['readings']) ? (int) $summary['readings'] : 0)),
			array('Active alerts', number_format($active_alert_count)),
			array('Alert records included', number_format(count($alerts))),
		);
		$x = 32;
		foreach ($metrics as $metric)
		{
			$content .= $this->rect($x, 183, 187, 48, 'F8F5F0');
			$content .= $this->text($x + 9, 202, $this->fit_text($metric[0], 169, 12), 'F1', 12, '6B7280');
			$content .= $this->text($x + 9, 222, $this->fit_text($metric[1], 169, 14, 'F2'), 'F2', 14, '343A40');
			$x += 197;
		}

		$content .= $this->text(32, 257, 'CURRENT STATION SNAPSHOT', 'F2', 14, '651B2A');
		$sensor_status = isset($monitor['sensor_status']) ? $monitor['sensor_status'] : 'unavailable';
		$content .= $this->text(32, 276, 'Sensor status: ' . $this->sensor_status_label($sensor_status), 'F1', 12, '343A40');
		$content .= $this->text(285, 276, 'Warning classification: ' . $warning, 'F2', 14, $this->warning_color($monitor['warning_level'] ?? 'unavailable'));
		$content .= $this->text(32, 294, 'Latest timestamp: ' . $this->format_timestamp(isset($monitor['last_updated']) ? $monitor['last_updated'] : ''), 'F1', 12, '343A40');
		$content .= $this->text(285, 294, 'Rate of change: ' . $this->numeric_value(isset($monitor['rate_cm_min']) ? $monitor['rate_cm_min'] : NULL, ' cm/min'), 'F1', 12, '343A40');
		$content .= $this->text(32, 316, 'LAST 30-DAY READING SUMMARY', 'F2', 14, '651B2A');

		$available = ! empty($summary['available']) && ! empty($summary['readings']);
		$statistics = array(
			array('Minimum', $available ? number_format((float) $summary['min_level'], 2) . ' cm' : 'Unavailable'),
			array('Average', $available ? number_format((float) $summary['avg_level'], 2) . ' cm' : 'Unavailable'),
			array('Maximum', $available ? number_format((float) $summary['max_level'], 2) . ' cm' : 'Unavailable'),
		);
		$x = 32;
		foreach ($statistics as $statistic)
		{
			$content .= $this->rect($x, 325, 140, 42, 'FCFAF8');
			$content .= $this->text($x + 8, 343, $statistic[0], 'F1', 12, '6B7280');
			$content .= $this->text($x + 8, 361, $statistic[1], 'F2', 14, '343A40');
			$x += 150;
		}

		$counts = isset($summary['warning_counts']) && is_array($summary['warning_counts']) ? $summary['warning_counts'] : array();
		$content .= $this->text(32, 388, 'READINGS BY WARNING LEVEL', 'F2', 14, '651B2A');
		$content .= $this->legend_item(32, 407, 'Alert Level 1 (Green): ' . (int) (isset($counts['green']) ? $counts['green'] : 0), '16834a');
		$content .= $this->legend_item(290, 407, 'Alert Level 2 (Yellow): ' . (int) (isset($counts['yellow']) ? $counts['yellow'] : 0), 'c48a00');
		$content .= $this->legend_item(548, 407, 'Alert Level 3 (Red): ' . (int) (isset($counts['red']) ? $counts['red'] : 0), 'c3323c');
		$content .= $this->text(32, 431, $this->fit_text($this->option($options, 'threshold_note', 'Configured starting thresholds are provisional and require field validation.'), $this->page_width - 64, 12), 'F1', 12, '6B7280');
		$content .= $this->text(32, 448, 'Alert rows cover the 20 most recent stored events and may include dates outside the reading period.', 'F1', 12, '6B7280');
		$content .= $this->render_signature_block(484);
		$content .= $this->render_report_footer(1, $page_count, $options);
		$content .= "Q\n";
		return $content;
	}

	protected function render_reading_page($rows, $page_number, $page_count, $summary, $options)
	{
		$content = "q\n";
		$content .= $this->render_letterhead($options['logos'], 'Daguitan Bridge Flood Monitoring Station');
		$content .= $this->render_document_metadata(
			'WATER LEVEL READING DETAIL',
			'Historical readings; warning labels use current configured thresholds. Sensor status is age-derived at export, not stored per reading.',
			$this->option($options, 'reporting_period', 'Last 30 days'),
			$options
		);
		$content .= $this->text(32, 184, 'Reading detail ' . ($rows ? '· ' . count($rows) . ' records on this page' : '· no records available'), 'F1', 12, '6B7280');
		$columns = array(
			array('Date/time', 120),
			array('Level cm', 82),
			array('Trend', 64),
			array('Rate/min', 90),
			array('Next estimate', 128),
			array('Warning level', 120),
			array('Sensor', 88),
			array('Sync', 86),
		);
		$header_top = 198;
		$content .= $this->table_header($columns, $header_top);
		if (empty($rows))
		{
			$content .= $this->rect(32, $header_top + 24, $this->page_width - 64, 30, 'F8F5F0');
			$content .= $this->text(40, $header_top + 43, 'No stored water-level readings are available for this period.', 'F1', 12, '4B5563');
		}
		else
		{
			foreach ($rows as $index => $row)
			{
				$row_top = $header_top + 24 + ($index * $this->row_height);
				$fill = ($index % 2 === 0) ? 'FAF8F5' : 'FFFFFF';
				$content .= $this->rect(32, $row_top, $this->page_width - 64, $this->row_height, $fill);
				$values = array(
					date('Y-m-d H:i:s', (int) $row['ts']),
					is_numeric($row['water_level_cm']) ? number_format((float) $row['water_level_cm'], 2) : 'Not available',
					$row['trend_label'],
					$this->numeric_value($row['rate_cm_min'], ''),
					$row['ett_label'],
					$row['warning_label'],
					$row['sensor_label'],
					$row['sync_status'],
				);
				$x = 32;
				foreach ($columns as $column_index => $column)
				{
					if ($column_index === 5)
					{
						$content .= $this->warning_cell($x + 3, $row_top + 1, $column[1] - 6, $this->row_height - 2, $values[$column_index], $row['warning_level']);
					}
					else
					{
						$lines = $this->wrap_text_to_width($values[$column_index], $column[1] - 10);
						foreach ($lines as $line_index => $line)
						{
							$content .= $this->text($x + 5, $row_top + 14 + ($line_index * 14), $line, 'F1', 12, '343A40');
						}
					}
					$x += $column[1];
				}
				$content .= $this->line(32, $row_top + $this->row_height, $this->page_width - 32, $row_top + $this->row_height, 'E5E0D9', 0.35);
			}
		}
		$content .= $this->render_report_footer($page_number, $page_count, $options);
		$content .= "Q\n";
		return $content;
	}

	protected function render_alert_page($rows, $page_number, $page_count, $summary, $options)
	{
		$content = "q\n";
		$content .= $this->render_letterhead($options['logos'], 'Daguitan Bridge Flood Monitoring Station');
		$content .= $this->render_document_metadata(
			'FLOOD ALERT HISTORY',
			'Stored alert events. Active means awaiting acknowledgement; it does not, by itself, confirm a current flood condition.',
			'Latest 20 recorded alerts; all dates',
			$options
		);
		$content .= $this->text(32, 184, 'Alert history ' . ($rows ? '· ' . count($rows) . ' records on this page' : '· no records available'), 'F1', 12, '6B7280');
		$columns = array(
			array('ID', 42),
			array('Triggered at', 112),
			array('Warning level', 123),
			array('Water cm', 80),
			array('Alert title', 190),
			array('Status', 85),
			array('Acknowledgement', 146),
		);
		$header_top = 198;
		$content .= $this->table_header($columns, $header_top);
		if (empty($rows))
		{
			$content .= $this->rect(32, $header_top + 24, $this->page_width - 64, 30, 'F8F5F0');
			$content .= $this->text(40, $header_top + 43, 'No stored flood alert events are available.', 'F1', 12, '4B5563');
		}
		else
		{
			foreach ($rows as $index => $row)
			{
				$row_top = $header_top + 24 + ($index * $this->row_height);
				$fill = ($index % 2 === 0) ? 'FAF8F5' : 'FFFFFF';
				$content .= $this->rect(32, $row_top, $this->page_width - 64, $this->row_height, $fill);
				$acknowledged = ! empty($row['acknowledged_at'])
					? $this->format_timestamp($row['acknowledged_at'])
						. (! empty($row['acknowledged_by']) ? ' · ' . $row['acknowledged_by'] : '')
					: 'Not recorded';
				$values = array(
					isset($row['id']) ? (string) (int) $row['id'] : '',
					$this->format_timestamp(isset($row['triggered_at']) ? $row['triggered_at'] : ''),
					$this->warning_label(isset($row['warning_level']) ? $row['warning_level'] : ''),
					$this->numeric_value(isset($row['water_level_cm']) ? $row['water_level_cm'] : NULL, ''),
					isset($row['title']) ? $row['title'] : '',
					isset($row['status']) ? ucfirst($row['status']) : 'Unavailable',
					$acknowledged,
				);
				$x = 32;
				foreach ($columns as $column_index => $column)
				{
					if ($column_index === 2)
					{
						$content .= $this->warning_cell($x + 3, $row_top + 1, $column[1] - 6, $this->row_height - 2, $values[$column_index], isset($row['warning_level']) ? $row['warning_level'] : '');
					}
					else
					{
						$lines = $this->wrap_text_to_width($values[$column_index], $column[1] - 10);
						foreach ($lines as $line_index => $line)
						{
							$content .= $this->text($x + 5, $row_top + 14 + ($line_index * 14), $line, 'F1', 12, '343A40');
						}
					}
					$x += $column[1];
				}
				$content .= $this->line(32, $row_top + $this->row_height, $this->page_width - 32, $row_top + $this->row_height, 'E5E0D9', 0.35);
			}
		}
		$content .= $this->render_report_footer($page_number, $page_count, $options);
		$content .= "Q\n";
		return $content;
	}

	protected function table_header($columns, $top)
	{
		$content = $this->rect(32, $top, $this->page_width - 64, 24, '651B2A');
		$x = 32;
		foreach ($columns as $column)
		{
			$content .= $this->text($x + 5, $top + 17, $this->fit_text($column[0], $column[1] - 10, 14, 'F2'), 'F2', 14, 'FFFFFF');
			$x += $column[1];
		}
		return $content;
	}

	protected function warning_cell($x, $top, $width, $height, $label, $level)
	{
		$colors = array(
			'green' => array('E8F4EC', '12643B'),
			'yellow' => array('FFF5D9', '805B00'),
			'red' => array('FDEBED', '9F2430'),
			'below_alert_1' => array('F1F3F5', '596273'),
			'unavailable' => array('F1F3F5', '596273'),
		);
		$color = isset($colors[$level]) ? $colors[$level] : $colors['unavailable'];
		$content = $this->rect($x, $top, $width, $height, $color[0]);
		$lines = $this->wrap_text_to_width($label, $width - 8, 'F2');
		$line_top = $top + (($height - ((count($lines) - 1) * 14)) / 2) + 5;
		foreach ($lines as $line_index => $line)
		{
			$content .= $this->text($x + 4, $line_top + ($line_index * 14), $line, 'F2', 14, $color[1]);
		}
		return $content;
	}

	protected function legend_item($x, $top, $label, $color)
	{
		return $this->line($x, $top - 3, $x + 17, $top - 3, $color, 2)
			. $this->text($x + 22, $top, $this->fit_text($label, 210, 12), 'F1', 12, '4B5563');
	}

	protected function warning_label($level)
	{
		$labels = array(
			'green' => 'Alert Level 1 (Green)',
			'yellow' => 'Alert Level 2 (Yellow)',
			'red' => 'Alert Level 3 (Red)',
			'below_alert_1' => 'Below Alert Level 1',
			'unavailable' => 'Unavailable',
		);
		return isset($labels[$level]) ? $labels[$level] : 'Warning level unavailable';
	}

	protected function warning_color($level)
	{
		$colors = array('green' => '12643B', 'yellow' => '805B00', 'red' => '9F2430');
		return isset($colors[$level]) ? $colors[$level] : '596273';
	}

	protected function sensor_status_label($status)
	{
		$labels = array(
			'online' => 'Online',
			'offline' => 'Offline',
			'waiting' => 'Waiting for telemetry',
			'unknown' => 'Unavailable',
		);
		return isset($labels[$status]) ? $labels[$status] : 'Unavailable';
	}

	protected function numeric_value($value, $suffix)
	{
		return is_numeric($value) && is_finite((float) $value)
			? number_format((float) $value, 2) . $suffix
			: 'Unavailable';
	}

	protected function format_timestamp($value)
	{
		$timestamp = is_numeric($value) ? (int) $value : strtotime((string) $value);
		return $timestamp === FALSE ? 'Not recorded' : date('Y-m-d H:i:s', $timestamp);
	}
}
