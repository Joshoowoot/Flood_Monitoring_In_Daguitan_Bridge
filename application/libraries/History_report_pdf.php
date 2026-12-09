<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . DIRECTORY_SEPARATOR . 'Report_pdf_base.php';

class History_report_pdf extends Report_pdf_base
{
	protected $row_height = 44;
	protected $rows_per_page = 7;

	public function render($rows, $options = array())
	{
		$logos = $this->load_report_logos();
		$options['logos'] = $logos;

		$table_page_count = max(1, (int) ceil(count($rows) / $this->rows_per_page));
		$page_count = 1 + $table_page_count;
		$pages = array($this->render_summary_page($this->summarize_rows($rows), $options, $page_count));
		for ($page_index = 0; $page_index < $table_page_count; $page_index++)
		{
			$page_rows = array_slice($rows, $page_index * $this->rows_per_page, $this->rows_per_page);
			$pages[] = $this->render_page($page_rows, $page_index + 2, $page_count, $options);
		}

		return $this->assemble_pdf($pages, $logos);
	}

	protected function summarize_rows($rows)
	{
		$summary = array('count' => 0, 'min' => NULL, 'max' => NULL, 'average' => NULL);
		if (empty($rows))
		{
			return $summary;
		}

		$levels = array();
		foreach ($rows as $row)
		{
			if (isset($row['water_level_cm']) && is_numeric($row['water_level_cm']) && is_finite((float) $row['water_level_cm']) && (float) $row['water_level_cm'] >= 0)
			{
				$levels[] = (float) $row['water_level_cm'];
			}
		}
		$summary['count'] = count($levels);
		if (empty($levels))
		{
			return $summary;
		}
		$summary['min'] = min($levels);
		$summary['max'] = max($levels);
		$summary['average'] = array_sum($levels) / count($levels);
		return $summary;
	}

	protected function render_summary_page($summary, $options, $page_count)
	{
		$content = "q\n";
		$content .= $this->render_letterhead($options['logos'], 'Daguitan Bridge Flood Monitoring Station');
		$content .= $this->render_document_metadata(
			'WATER LEVEL MONITORING REPORT',
			'Historical station readings. Warning levels use current thresholds; sensor status reflects age at export.',
			$this->option($options, 'reporting_period', 'All available dates'),
			$options
		);
		$content .= $this->text(32, 184, 'Chart period: ' . $this->option($options, 'chart_label', 'Past 7 days'), 'F1', 12, '6B7280');

		$unavailable = 'Unavailable';
		$metrics = array(
			array('Included readings', number_format($summary['count'])),
			array('Lowest level', $summary['count'] ? number_format($summary['min'], 2) . ' cm' : $unavailable),
			array('Average level', $summary['count'] ? number_format($summary['average'], 2) . ' cm' : $unavailable),
			array('Highest level', $summary['count'] ? number_format($summary['max'], 2) . ' cm' : $unavailable),
		);
		$x = 32;
		foreach ($metrics as $metric)
		{
			$content .= $this->rect($x, 196, 187, 48, 'F8F5F0');
			$content .= $this->text($x + 10, 216, $metric[0], 'F1', 12, '6B7280');
			$content .= $this->text($x + 10, 237, $this->fit_text($metric[1], 167, 14, 'F2'), 'F2', 14, '343A40');
			$x += 197;
		}
		$content .= $this->text(32, 258, 'Summary is calculated only from the readings included in this report.', 'F1', 12, '6B7280');
		$content .= $this->text(32, 276, 'Average water level by warning category | ' . $this->option($options, 'chart_label', 'Past 7 days'), 'F2', 14, '343A40');
		$content .= $this->legend_item(32, 293, 'Alert Level 1 · Green', '16834a');
		$content .= $this->legend_item(250, 293, 'Alert Level 2 · Yellow', 'c48a00');
		$content .= $this->legend_item(468, 293, 'Alert Level 3 · Red', 'c3323c');
		$content .= $this->chart_graphics($options);
		$content .= $this->render_signature_block(488);
		$content .= $this->render_report_footer(1, $page_count, $options);
		$content .= "Q\n";
		return $content;
	}

	protected function render_page($rows, $page_number, $page_count, $options)
	{
		$content = "q\n";
		$content .= $this->render_letterhead($options['logos'], 'Daguitan Bridge Flood Monitoring Station');
		$content .= $this->render_document_metadata(
			'WATER LEVEL MONITORING HISTORY',
			'Historical station readings. Warning levels use current thresholds; sensor status reflects age at export.',
			$this->option($options, 'reporting_period', 'All available dates'),
			$options
		);
		$content .= $this->text(32, 184, 'Records on this page: ' . count($rows) . ' | Chart period: ' . $this->option($options, 'chart_label', 'Past 7 days'), 'F1', 12, '6B7280');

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
		$x = $this->margin;
		$header_top = 198;
		$header_height = 24;
		$content .= $this->rect($x, $header_top, $this->page_width - (2 * $this->margin), $header_height, '651B2A');
		foreach ($columns as $column)
		{
			$content .= $this->text($x + 5, $header_top + 17, $this->fit_text($column[0], $column[1] - 10, 14, 'F2'), 'F2', 14, 'FFFFFF');
			$x += $column[1];
		}

		$top = $header_top + $header_height;
		if (empty($rows))
		{
			$content .= $this->rect($this->margin, $top, $this->page_width - (2 * $this->margin), 29, 'F8F5F0');
			$content .= $this->text($this->margin + 8, $top + 18, 'No station readings match the selected filters.', 'F1', 8, '4B5563');
		}
		else
		{
			foreach ($rows as $index => $row)
			{
				$row_top = $top + ($index * $this->row_height);
				$fill = ($index % 2 === 0) ? 'FAF8F5' : 'FFFFFF';
				$content .= $this->rect($this->margin, $row_top, $this->page_width - (2 * $this->margin), $this->row_height, $fill);
				$values = array(
					date('M j, Y g:i:s A', (int) $row['ts']),
					is_numeric($row['water_level_cm']) ? number_format((float) $row['water_level_cm'], 2) : 'Not available',
					$row['trend_label'],
					is_numeric($row['rate_cm_min']) ? number_format((float) $row['rate_cm_min'], 2) : 'Not available',
					$row['ett_label'],
					$row['warning_label'],
					$row['sensor_label'],
					$row['sync_status'],
				);
				$x = $this->margin;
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
				$content .= $this->line($this->margin, $row_top + $this->row_height, $this->page_width - $this->margin, $row_top + $this->row_height, 'E5E0D9', 0.35);
			}
		}

		$content .= $this->render_report_footer($page_number, $page_count, $options);
		$content .= "Q\n";

		return $content;
	}

	protected function legend_item($x, $top, $label, $color)
	{
		return $this->line($x, $top - 3, $x + 17, $top - 3, $color, 2)
			. $this->text($x + 22, $top, $label, 'F1', 12, '4B5563');
	}

	protected function chart_graphics($options)
	{
		$chart = isset($options['chart']) && is_array($options['chart']) ? $options['chart'] : array();
		$points = isset($chart['points']) && is_array($chart['points']) ? $chart['points'] : array();
		$start = isset($chart['start']) ? (float) $chart['start'] : 0;
		$end = isset($chart['end']) ? (float) $chart['end'] : $start + 1;
		$green = isset($options['green_threshold']) ? (float) $options['green_threshold'] : 0;
		$yellow = isset($options['yellow_threshold']) ? (float) $options['yellow_threshold'] : 0;
		$red = isset($options['red_threshold']) ? (float) $options['red_threshold'] : 0;
		$values = array();
		foreach ($points as $point)
		{
			foreach (array('green', 'yellow', 'red') as $key)
			{
				if (isset($point[$key]) && $point[$key] !== NULL)
				{
					$values[] = (float) $point[$key];
				}
			}
		}

		$max_value = empty($values) ? max($yellow, $red) : max($values);
		$max_y = max($green * 1.12, $yellow * 1.12, $red * 1.12, ceil($max_value * 1.12 * 2) / 2, 0.5);
		$left = 78;
		$right = $this->page_width - $this->margin;
		$top = 300;
		$bottom = 422;
		$plot_width = $right - $left;
		$plot_height = $bottom - $top;
		$content = $this->rect($left, $top, $plot_width, $plot_height, 'FCFCFB');
		$content .= $this->line($left, $top, $right, $top, 'D5D9DE', 0.5);
		$content .= $this->line($left, $bottom, $right, $bottom, 'AEB6C0', 0.7);
		$content .= $this->line($left, $top, $left, $bottom, 'AEB6C0', 0.7);

		for ($tick = 0; $tick <= 4; $tick++)
		{
			$value = ($max_y / 4) * $tick;
			$y = $bottom - (($value / $max_y) * $plot_height);
			$content .= $this->line($left, $y, $right, $y, 'E5E8EB', 0.45);
			$content .= $this->text(34, $y + 4, number_format($value, 1) . ' cm', 'F1', 12, '687585');
		}

		foreach (array(array($green, '16834a'), array($yellow, 'b47e00'), array($red, 'b3323c')) as $threshold)
		{
			$y = $bottom - (($threshold[0] / $max_y) * $plot_height);
			$content .= $this->dashed_line($left, $y, $right, $y, $threshold[1]);
		}

		$series = array(
			array('key' => 'green', 'color' => '16834a'),
			array('key' => 'yellow', 'color' => 'c48a00'),
			array('key' => 'red', 'color' => 'c3323c'),
		);
		foreach ($series as $line)
		{
			$previous = NULL;
			foreach ($points as $point)
			{
				if ( ! isset($point[$line['key']]) || $point[$line['key']] === NULL || $end <= $start)
				{
					$previous = NULL;
					continue;
				}
				$x = $left + (((float) $point['ts'] - $start) / ($end - $start) * $plot_width);
				$y = $bottom - (((float) $point[$line['key']] / $max_y) * $plot_height);
				if ($previous !== NULL)
				{
					$content .= $this->line($previous[0], $previous[1], $x, $y, $line['color'], 1.4);
				}
				if (count($points) <= 48)
				{
					$content .= $this->rect($x - 1.4, $y - 1.4, 2.8, 2.8, $line['color']);
				}
				$previous = array($x, $y);
			}
		}

		if (empty($points))
		{
			$content .= $this->text(250, 385, 'No readings are available for this chart period.', 'F1', 9, '6B7280');
		}
		else
		{
			$label_count = min(6, count($points));
			for ($label_index = 0; $label_index < $label_count; $label_index++)
			{
				$point_index = $label_count === 1 ? 0 : (int) round($label_index * (count($points) - 1) / ($label_count - 1));
				$point = $points[$point_index];
				if (empty($point['label']))
				{
					continue;
				}
				$x = $left + (((float) $point['ts'] - $start) / max(1, $end - $start) * $plot_width);
				$text_x = max($left, min($right - 72, $x - (strlen($point['label']) * 3.3)));
				$content .= $this->text($text_x, 436, $this->fit_text($point['label'], 72, 12), 'F1', 12, '687585');
			}
		}

		$threshold_note = 'Provisional thresholds (cm): L1 Green ' . number_format($green, 2)
			. ' | L2 Yellow ' . number_format($yellow, 2)
			. ' | L3 Red ' . number_format($red, 2);
		$content .= $this->text(32, 457, $this->fit_text($threshold_note, $this->page_width - 64, 12), 'F1', 12, '6B7280');
		$content .= $this->text(32, 474, 'Calibration requires field validation. Chart lines show historical averages by warning category.', 'F1', 12, '6B7280');
		return $content;
	}

	protected function warning_cell($x, $top, $width, $height, $label, $level)
	{
		$styles = array(
			'green' => array('E8F4EC', '12643B'),
			'yellow' => array('FFF5D9', '805B00'),
			'red' => array('FDEBED', '9F2430'),
			'below_alert_1' => array('F1F3F5', '596273'),
			'unavailable' => array('F1F3F5', '596273'),
		);
		$style = isset($styles[$level]) ? $styles[$level] : $styles['unavailable'];
		$content = $this->rect($x, $top, $width, $height, $style[0]);
		$lines = $this->wrap_text_to_width($label, $width - 8, 'F2');
		$line_top = $top + (($height - ((count($lines) - 1) * 14)) / 2) + 5;
		foreach ($lines as $line_index => $line)
		{
			$content .= $this->text($x + 4, $line_top + ($line_index * 14), $line, 'F2', 14, $style[1]);
		}
		return $content;
	}

	protected function dashed_line($x1, $top1, $x2, $top2, $color)
	{
		$y1 = $this->page_height - $top1;
		$y2 = $this->page_height - $top2;
		return $this->rgb($color) . " RG 0.8 w [3 2] 0 d " . $x1 . ' ' . $y1 . ' m ' . $x2 . ' ' . $y2 . " l S [] 0 d\n";
	}

	protected function assemble_pdf($pages, $logos)
	{
		return parent::assemble_pdf($pages, $logos);
	}

	protected function image($x, $top, $width, $height, $resource = 'Im0')
	{
		return parent::image($x, $top, $width, $height, $resource);
	}

	protected function text($x, $top, $text, $font, $size, $color)
	{
		$size = $font === 'F2' ? 14 : 12;
		$y = $this->page_height - $top;
		$rgb = $this->rgb($color);
		return $rgb . " rg\nBT\n/" . $font . ' ' . $size . " Tf\n1 0 0 1 " . $x . ' ' . $y . " Tm\n(" . $this->escape_text($text) . ") Tj\nET\n";
	}

	protected function rect($x, $top, $width, $height, $color)
	{
		$y = $this->page_height - $top - $height;
		return $this->rgb($color) . ' rg ' . $x . ' ' . $y . ' ' . $width . ' ' . $height . " re f\n";
	}

	protected function line($x1, $top1, $x2, $top2, $color, $width)
	{
		$y1 = $this->page_height - $top1;
		$y2 = $this->page_height - $top2;
		return $this->rgb($color) . ' RG ' . $width . ' w ' . $x1 . ' ' . $y1 . ' m ' . $x2 . ' ' . $y2 . " l S\n";
	}

	protected function escape_text($text)
	{
		$text = (string) $text;
		if (function_exists('iconv'))
		{
			$converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
			if ($converted !== FALSE)
			{
				$text = $converted;
			}
		}
		$text = preg_replace('/[^\x20-\xFF]/', '?', $text);
		return str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $text);
	}

	protected function fit_text($text, $width, $font_size, $font = 'F1')
	{
		return parent::fit_text($text, $width, $font_size, $font);
	}

	protected function option($options, $key, $default)
	{
		return isset($options[$key]) ? (string) $options[$key] : $default;
	}

	protected function warning_label($warning)
	{
		$labels = array(
			''       => 'All levels',
			'green'  => 'Alert Level 1 (Green) - Green Warning',
			'yellow' => 'Alert Level 2 (Yellow) - Yellow Warning',
			'red'    => 'Alert Level 3 (Red) - Red Warning',
			'below_alert_1' => 'Below Alert Level 1',
			'unavailable' => 'Unavailable',
		);
		return isset($labels[$warning]) ? $labels[$warning] : 'Unrecognized filter';
	}

	protected function rgb($hex)
	{
		return sprintf(
			'%.3f %.3f %.3f',
			hexdec(substr($hex, 0, 2)) / 255,
			hexdec(substr($hex, 2, 2)) / 255,
			hexdec(substr($hex, 4, 2)) / 255
		);
	}
}
