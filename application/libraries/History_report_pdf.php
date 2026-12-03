<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class History_report_pdf
{
	protected $page_width = 792;
	protected $page_height = 612;
	protected $margin = 32;
	protected $row_height = 15;
	protected $rows_per_page = 25;

	public function render($rows, $options = array())
	{
		$logo_path = FCPATH . 'assets' . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'DULAG LOGO.jpg';
		if ( ! is_file($logo_path) || ! is_readable($logo_path))
		{
			throw new RuntimeException('The Dulag seal image is missing or unreadable.');
		}
		$logo_data = file_get_contents($logo_path);
		$logo_info = getimagesize($logo_path);
		if ($logo_data === FALSE || $logo_info === FALSE || $logo_info[2] !== IMAGETYPE_JPEG)
		{
			throw new RuntimeException('The Dulag seal image could not be read as a valid JPEG.');
		}

		$table_page_count = max(1, (int) ceil(count($rows) / $this->rows_per_page));
		$page_count = 1 + $table_page_count;
		$pages = array($this->render_summary_page($this->summarize_rows($rows), $options, $page_count));
		for ($page_index = 0; $page_index < $table_page_count; $page_index++)
		{
			$page_rows = array_slice($rows, $page_index * $this->rows_per_page, $this->rows_per_page);
			$pages[] = $this->render_page($page_rows, $page_index + 2, $page_count, $options);
		}

		return $this->assemble_pdf($pages, $logo_data, $logo_info[0], $logo_info[1]);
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
		$content .= $this->image(36, 20, 52, 52);
		$content .= $this->text(99, 31, 'REPUBLIC OF THE PHILIPPINES', 'F1', 8, '4B5563');
		$content .= $this->text(99, 44, 'PROVINCE OF LEYTE | MUNICIPALITY OF DULAG', 'F2', 9, '202124');
		$content .= $this->text(99, 58, 'MUNICIPAL DISASTER RISK REDUCTION AND MANAGEMENT OFFICE', 'F2', 9, '202124');
		$content .= $this->text(99, 72, 'Daguitan Bridge Flood Monitoring Station', 'F1', 8, '4B5563');
		$content .= $this->line(32, 87, 760, 87, '7A1E2C', 1.5);

		$content .= $this->text(32, 111, 'WATER LEVEL MONITORING REPORT', 'F2', 15, '651B2A');
		$date_range = 'Reading filter | ' . $this->option($options, 'date_from', 'All available dates') . ' - ' . $this->option($options, 'date_to', 'Present');
		$content .= $this->text(32, 128, $this->fit_text($date_range, 720, 8), 'F1', 8, '343A40');
		$content .= $this->text(32, 142, 'Warning filter: ' . $this->warning_label($this->option($options, 'warning', '')), 'F1', 8, '343A40');
		$content .= $this->text(514, 142, 'Generated: ' . $this->option($options, 'generated', date('F j, Y g:i:s A')), 'F1', 8, '343A40');
		$content .= $this->text(32, 157, 'Chart period: ' . $this->option($options, 'chart_label', 'Past 7 days'), 'F1', 7, '6B7280');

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
			$content .= $this->rect($x, 171, 174, 50, 'F8F5F0');
			$content .= $this->text($x + 10, 190, $metric[0], 'F1', 7, '6B7280');
			$content .= $this->text($x + 10, 210, $this->fit_text($metric[1], 154, 11), 'F2', 11, '343A40');
			$x += 184;
		}
		$content .= $this->text(32, 237, 'Summary is calculated only from the readings included in this report.', 'F1', 7, '6B7280');
		$content .= $this->text(32, 257, 'Average water level by warning category | ' . $this->option($options, 'chart_label', 'Past 7 days'), 'F2', 9, '343A40');
		$content .= $this->legend_item(32, 273, 'Alert Level 1 · Green', '16834a');
		$content .= $this->legend_item(178, 273, 'Alert Level 2 · Yellow', 'c48a00');
		$content .= $this->legend_item(350, 273, 'Alert Level 3 · Red', 'c3323c');
		$content .= $this->chart_graphics($options);
		$content .= $this->line(32, 570, 760, 570, 'D6D0C8', 0.7);
		$content .= $this->text(32, 588, 'Daquitan Monitor | Summary of included station records', 'F1', 7, '6B7280');
		$content .= $this->text(660, 588, 'Page 1 of ' . $page_count, 'F1', 7, '6B7280');
		$content .= "Q\n";
		return $content;
	}

	protected function render_page($rows, $page_number, $page_count, $options)
	{
		$content = "q\n";
		$content .= $this->image(36, 20, 52, 52);
		$content .= $this->text(99, 31, 'REPUBLIC OF THE PHILIPPINES', 'F1', 8, '4B5563');
		$content .= $this->text(99, 44, 'PROVINCE OF LEYTE | MUNICIPALITY OF DULAG', 'F2', 9, '202124');
		$content .= $this->text(99, 58, 'MUNICIPAL DISASTER RISK REDUCTION AND MANAGEMENT OFFICE', 'F2', 9, '202124');
		$content .= $this->text(99, 72, 'Daguitan Bridge Flood Monitoring Station', 'F1', 8, '4B5563');
		$content .= $this->line(32, 87, 760, 87, '7A1E2C', 1.5);

		$content .= $this->text(32, 111, 'WATER LEVEL MONITORING HISTORY', 'F2', 15, '651B2A');
		$date_range = 'Monitoring records | ' . $this->option($options, 'date_from', 'All available dates') . ' - ' . $this->option($options, 'date_to', 'Present');
		$content .= $this->text(32, 128, $this->fit_text($date_range, 720, 8), 'F1', 8, '343A40');
		$warning = $this->warning_label($this->option($options, 'warning', ''));
		$content .= $this->text(32, 142, 'Warning filter: ' . $warning, 'F1', 8, '343A40');
		$content .= $this->text(514, 142, 'Generated: ' . $this->option($options, 'generated', date('F j, Y g:i:s A')), 'F1', 8, '343A40');
		$content .= $this->text(32, 157, 'Total records: ' . $this->option($options, 'record_count', count($rows)), 'F1', 7, '6B7280');

		$columns = array(
			array('Date / time', 112),
			array('Water level', 75),
			array('Trend', 62),
			array('Rate', 82),
			array('Est. TT', 115),
			array('Warning', 100),
			array('Sensor', 88),
			array('Sync status', 94),
		);
		$x = $this->margin;
		$header_top = 169;
		$header_height = 22;
		$content .= $this->rect($x, $header_top, $this->page_width - (2 * $this->margin), $header_height, '651B2A');
		foreach ($columns as $column)
		{
			$content .= $this->text($x + 5, $header_top + 15, $column[0], 'F2', 7.5, 'FFFFFF');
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
					is_numeric($row['water_level_cm']) ? number_format((float) $row['water_level_cm'], 2) . ' cm' : 'Not available',
					$row['trend_label'],
					is_numeric($row['rate_cm_min']) ? number_format((float) $row['rate_cm_min'], 2) . ' cm/min' : '—',
					$row['ett_label'],
					$row['warning_label'],
					$row['sensor_label'],
					$row['sync_status'],
				);
				$x = $this->margin;
				foreach ($columns as $column_index => $column)
				{
					$content .= $this->text($x + 5, $row_top + 10.5, $this->fit_text($values[$column_index], $column[1] - 10, 7), 'F1', 7, '343A40');
					$x += $column[1];
				}
				$content .= $this->line($this->margin, $row_top + $this->row_height, $this->page_width - $this->margin, $row_top + $this->row_height, 'E5E0D9', 0.35);
			}
		}

		$content .= $this->line(32, 570, 760, 570, 'D6D0C8', 0.7);
		$content .= $this->text(32, 588, 'Daquitan Monitor | Official station records', 'F1', 7, '6B7280');
		$content .= $this->text(660, 588, 'Page ' . $page_number . ' of ' . $page_count, 'F1', 7, '6B7280');
		$content .= "Q\n";

		return $content;
	}

	protected function legend_item($x, $top, $label, $color)
	{
		return $this->line($x, $top - 3, $x + 17, $top - 3, $color, 2)
			. $this->text($x + 22, $top, $label, 'F1', 7, '4B5563');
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
		$right = 750;
		$top = 286;
		$bottom = 482;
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
			$content .= $this->text(34, $y + 3, number_format($value, 1) . ' cm', 'F1', 6.5, '687585');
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
				$text_x = max($left, min($right - 36, $x - (strlen($point['label']) * 1.7)));
				$content .= $this->text($text_x, 495, $this->fit_text($point['label'], 72, 6), 'F1', 6, '687585');
			}
		}

		$threshold_note = 'Starting thresholds: Alert Level 1 · Green ' . number_format($green, 2) . ' cm | Alert Level 2 · Yellow '
			. number_format($yellow, 2) . ' cm | Alert Level 3 · Red ' . number_format($red, 2) . ' cm';
		$content .= $this->text(32, 524, $threshold_note, 'F1', 7, '6B7280');
		$content .= $this->text(32, 540, 'Chart values are averages of stored readings, grouped by the warning category at each timestamp.', 'F1', 7, '6B7280');
		return $content;
	}

	protected function dashed_line($x1, $top1, $x2, $top2, $color)
	{
		$y1 = $this->page_height - $top1;
		$y2 = $this->page_height - $top2;
		return $this->rgb($color) . " RG 0.8 w [3 2] 0 d " . $x1 . ' ' . $y1 . ' m ' . $x2 . ' ' . $y2 . " l S [] 0 d\n";
	}

	protected function assemble_pdf($pages, $logo_data, $logo_width, $logo_height)
	{
		$objects = array();
		$objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
		$objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
		$objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
		$objects[5] = '<< /Type /XObject /Subtype /Image /Width ' . (int) $logo_width . ' /Height ' . (int) $logo_height . ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' . strlen($logo_data) . " >>\nstream\n" . $logo_data . "\nendstream";

		$page_ids = array();
		foreach ($pages as $index => $content)
		{
			$page_id = 6 + ($index * 2);
			$content_id = $page_id + 1;
			$page_ids[] = $page_id . ' 0 R';
			$objects[$page_id] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->page_width . ' ' . $this->page_height . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> /XObject << /Im0 5 0 R >> >> /Contents ' . $content_id . ' 0 R >>';
			$objects[$content_id] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "endstream";
		}
		$objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $page_ids) . '] /Count ' . count($pages) . ' >>';
		ksort($objects);

		$pdf = "%PDF-1.4\n";
		$offsets = array(0);
		foreach ($objects as $object_id => $object)
		{
			$offsets[$object_id] = strlen($pdf);
			$pdf .= $object_id . " 0 obj\n" . $object . "\nendobj\n";
		}

		$xref_offset = strlen($pdf);
		$object_count = max(array_keys($objects)) + 1;
		$pdf .= "xref\n0 " . $object_count . "\n0000000000 65535 f \n";
		for ($object_id = 1; $object_id < $object_count; $object_id++)
		{
			$pdf .= sprintf("%010d 00000 n \n", isset($offsets[$object_id]) ? $offsets[$object_id] : 0);
		}
		$pdf .= "trailer\n<< /Size " . $object_count . " /Root 1 0 R >>\nstartxref\n" . $xref_offset . "\n%%EOF";

		return $pdf;
	}

	protected function image($x, $top, $width, $height)
	{
		$bottom = $this->page_height - $top - $height;
		return "q\n" . $width . " 0 0 " . $height . ' ' . $x . ' ' . $bottom . " cm\n/Im0 Do\nQ\n";
	}

	protected function text($x, $top, $text, $font, $size, $color)
	{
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
			$converted = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
			if ($converted !== FALSE)
			{
				$text = $converted;
			}
		}
		$text = preg_replace('/[^\x20-\xFF]/', '?', $text);
		return str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $text);
	}

	protected function fit_text($text, $width, $font_size)
	{
		$text = (string) $text;
		$max_chars = max(1, (int) floor($width / ($font_size * 0.55)));
		if (strlen($text) > $max_chars)
		{
			$text = substr($text, 0, max(1, $max_chars - 3)) . '...';
		}
		return $text;
	}

	protected function option($options, $key, $default)
	{
		return isset($options[$key]) ? (string) $options[$key] : $default;
	}

	protected function warning_label($warning)
	{
		$labels = array(
			''       => 'All levels',
			'green'  => 'Alert Level 1 · Green Warning',
			'yellow' => 'Alert Level 2 · Yellow Warning',
			'red'    => 'Alert Level 3 · Red Warning',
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
