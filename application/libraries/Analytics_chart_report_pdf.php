<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . DIRECTORY_SEPARATOR . 'Report_pdf_base.php';

class Analytics_chart_report_pdf extends Report_pdf_base
{
	protected $rows_per_page = 22;
	protected $first_page_rows = 10;

	public function render($definition, $options = array())
	{
		$logos = $this->load_report_logos();
		$options['logos'] = $logos;
		$rows = isset($definition['rows']) && is_array($definition['rows']) ? $definition['rows'] : array();
		$remaining = max(0, count($rows) - $this->first_page_rows);
		$page_count = 1 + (int) ceil($remaining / $this->rows_per_page);
		$pages = array();

		$first_rows = array_slice($rows, 0, $this->first_page_rows);
		$pages[] = $this->render_first_page($definition, $first_rows, $options, $page_count);
		for ($offset = $this->first_page_rows; $offset < count($rows); $offset += $this->rows_per_page)
		{
			$page_rows = array_slice($rows, $offset, $this->rows_per_page);
			$page_number = 2 + (int) floor(($offset - $this->first_page_rows) / $this->rows_per_page);
			$pages[] = $this->render_detail_page($definition, $page_rows, $page_number, $page_count, $options);
		}

		return $this->assemble_pdf($pages, $logos);
	}

	protected function render_first_page($definition, $rows, $options, $page_count)
	{
		$content = "q\n";
		$content .= $this->render_letterhead($options['logos'], 'Daguitan Bridge Flood Monitoring Station');
		$content .= $this->render_document_metadata(
			$this->option($definition, 'title', 'Analytics chart') . ' data report',
			$this->option($definition, 'description', 'Chart data for the selected reporting period.'),
			$this->option($options, 'reporting_period', 'Selected period'),
			$options
		);
		$content .= $this->text(32, 178, 'GRAPH PREVIEW | ' . $this->option($definition, 'unit', ''), 'F2', 7.5, '651B2A');
		if (isset($definition['plot_type']) && $definition['plot_type'] === 'line')
		{
			$legend = array(
				array(220, 'Alert 1 ' . number_format((float) $options['green_threshold'], 2) . ' cm', '16834A'),
				array(405, 'Alert 2 ' . number_format((float) $options['yellow_threshold'], 2) . ' cm', 'C48A00'),
				array(590, 'Alert 3 ' . number_format((float) $options['red_threshold'], 2) . ' cm', 'C3323C'),
			);
			foreach ($legend as $item)
			{
				$content .= $this->line($item[0], 176, $item[0] + 12, 176, $item[2], 1.2);
				$content .= $this->text($item[0] + 16, 178, $item[1], 'F1', 5.7, '4B5563');
			}
		}
		elseif (isset($definition['plot_type']) && $definition['plot_type'] === 'diverging')
		{
			$content .= $this->line(300, 176, 314, 176, '98283B', 1.5);
			$content .= $this->text(319, 178, 'Rising', 'F1', 6, '4B5563');
			$content .= $this->line(390, 176, 404, 176, '287887', 1.5);
			$content .= $this->text(409, 178, 'Falling', 'F1', 6, '4B5563');
		}
		$content .= $this->render_chart_plot($definition, $options);
		$content .= $this->render_data_table($definition, $rows, 344, TRUE);
		$content .= $this->render_report_footer(1, $page_count, $options);
		$content .= "Q\n";
		return $content;
	}

	protected function render_detail_page($definition, $rows, $page_number, $page_count, $options)
	{
		$content = "q\n";
		$content .= $this->render_letterhead($options['logos'], 'Daguitan Bridge Flood Monitoring Station');
		$content .= $this->render_document_metadata(
			$this->option($definition, 'title', 'Analytics chart') . ' data detail',
			'Continued chart data for the selected reporting period.',
			$this->option($options, 'reporting_period', 'Selected period'),
			$options
		);
		$content .= $this->render_data_table($definition, $rows, 183, FALSE);
		$content .= $this->render_report_footer($page_number, $page_count, $options);
		$content .= "Q\n";
		return $content;
	}

	protected function render_chart_plot($definition, $options)
	{
		$type = isset($definition['plot_type']) ? $definition['plot_type'] : 'bar';
		$rows = isset($definition['rows']) && is_array($definition['rows']) ? $definition['rows'] : array();
		if (empty($rows))
		{
			$content = $this->rect(32, 188, $this->page_width - 64, 136, 'FCFAF8');
			return $content . $this->text(48, 260, $this->option($definition, 'empty_message', 'No records are available for this period.'), 'F1', 8, '6B7280');
		}
		if ($type === 'line')
		{
			return $this->render_line_plot($rows, $options);
		}
		if ($type === 'diverging')
		{
			return $this->render_diverging_plot($rows);
		}
		if ($type === 'distribution')
		{
			return $this->render_distribution_plot($rows);
		}
		return $this->render_bar_plot($rows);
	}

	protected function render_line_plot($rows, $options)
	{
		$values = array();
		foreach ($rows as $row)
		{
			if (isset($row['value']) && is_numeric($row['value']))
			{
				$values[] = (float) $row['value'];
			}
		}
		if (empty($values))
		{
			return $this->text(48, 260, 'No numeric readings are available to plot.', 'F1', 8, '6B7280');
		}

		$plot_x = 74;
		$plot_y = 195;
		$plot_width = 700;
		$plot_height = 112;
		$minimum = min(0, min($values));
		$maximum = max($values);
		$red = isset($options['red_threshold']) ? (float) $options['red_threshold'] : 0;
		$maximum = max($maximum, $red) * 1.08;
		$maximum = max(1, $maximum);
		$range = max(0.001, $maximum - $minimum);
		$content = '';

		for ($tick = 0; $tick <= 4; $tick++)
		{
			$value = $minimum + ($range * $tick / 4);
			$y = $plot_y + $plot_height - ($tick * $plot_height / 4);
			$content .= $this->line($plot_x, $y, $plot_x + $plot_width, $y, 'E8E1DC', 0.45);
			$content .= $this->text(34, $y + 2, number_format($value, 1), 'F1', 6, '6B7280');
		}

		$thresholds = array(
			array(isset($options['green_threshold']) ? (float) $options['green_threshold'] : NULL, '16834A'),
			array(isset($options['yellow_threshold']) ? (float) $options['yellow_threshold'] : NULL, 'C48A00'),
			array(isset($options['red_threshold']) ? (float) $options['red_threshold'] : NULL, 'C3323C'),
		);
		foreach ($thresholds as $threshold)
		{
			if ($threshold[0] !== NULL && $threshold[0] >= $minimum && $threshold[0] <= $maximum)
			{
				$y = $plot_y + $plot_height - (($threshold[0] - $minimum) / $range * $plot_height);
				$content .= $this->line($plot_x, $y, $plot_x + $plot_width, $y, $threshold[1], 0.7);
			}
		}

		$previous = NULL;
		$valid_index = 0;
		foreach ($rows as $row)
		{
			if ( ! isset($row['value']) || ! is_numeric($row['value']))
			{
				continue;
			}
			$x = $plot_x + (count($values) > 1 ? $valid_index * $plot_width / (count($values) - 1) : $plot_width / 2);
			$y = $plot_y + $plot_height - (((float) $row['value'] - $minimum) / $range * $plot_height);
			if ($previous !== NULL)
			{
				$content .= $this->line($previous[0], $previous[1], $x, $y, '79172B', 1.8);
			}
			$previous = array($x, $y);
			$valid_index++;
		}
		return $content . $this->line($plot_x, $plot_y + $plot_height, $plot_x + $plot_width, $plot_y + $plot_height, 'B8AAA5', 0.8);
	}

	protected function render_bar_plot($rows)
	{
		$values = array();
		foreach ($rows as $row)
		{
			if (isset($row['value']) && is_numeric($row['value']))
			{
				$values[] = max(0, (float) $row['value']);
			}
		}
		if (empty($values))
		{
			return $this->text(48, 260, 'No numeric readings are available to plot.', 'F1', 8, '6B7280');
		}

		$plot_x = 58;
		$plot_y = 196;
		$plot_width = 718;
		$plot_height = 110;
		$maximum = max(1, max($values));
		$content = '';
		for ($tick = 0; $tick <= 4; $tick++)
		{
			$value = $maximum * $tick / 4;
			$y = $plot_y + $plot_height - ($tick * $plot_height / 4);
			$content .= $this->line($plot_x, $y, $plot_x + $plot_width, $y, 'E8E1DC', 0.45);
			$content .= $this->text(32, $y + 2, number_format($value, 1), 'F1', 6, '6B7280');
		}
		$slot_width = $plot_width / count($values);
		foreach ($values as $index => $value)
		{
			$bar_width = max(1, min(12, $slot_width * 0.62));
			$bar_height = $value / $maximum * $plot_height;
			$x = $plot_x + ($index * $slot_width) + (($slot_width - $bar_width) / 2);
			$content .= $this->rect($x, $plot_y + $plot_height - $bar_height, $bar_width, max(1, $bar_height), '287887');
		}
		return $content . $this->line($plot_x, $plot_y + $plot_height, $plot_x + $plot_width, $plot_y + $plot_height, 'B8AAA5', 0.8);
	}

	protected function render_diverging_plot($rows)
	{
		$values = array();
		foreach ($rows as $row)
		{
			if (isset($row['value']) && is_numeric($row['value']))
			{
				$values[] = $row;
			}
		}
		$values = array_slice($values, -14);
		if (empty($values))
		{
			return $this->text(48, 260, 'No interval rates are available to plot.', 'F1', 8, '6B7280');
		}

		$max = 0.001;
		foreach ($values as $row)
		{
			$max = max($max, abs((float) $row['value']));
		}
		$left = 215;
		$right = 775;
		$zero = ($left + $right) / 2;
		$scale = ($right - $left) / (2 * $max);
		$content = $this->line($zero, 193, $zero, 322, '62575A', 0.8);
		foreach ($values as $index => $row)
		{
			$y = 198 + ($index * 8.5);
			$value = (float) $row['value'];
			$end = $zero + ($value * $scale);
			$color = $value < 0 ? '287887' : ($value > 0 ? '98283B' : '91620F');
			$content .= $this->rect(min($zero, $end), $y, max(1.5, abs($end - $zero)), 5, $color);
			$content .= $this->text(34, $y + 4.5, $this->fit_text(isset($row['label']) ? $row['label'] : '', 170, 5.8), 'F1', 5.8, '62575A');
		}
		return $content;
	}

	protected function render_distribution_plot($rows)
	{
		$maximum = 1;
		foreach ($rows as $row)
		{
			if (isset($row['value']) && is_numeric($row['value']))
			{
				$maximum = max($maximum, (float) $row['value']);
			}
		}
		$bar_x = 260;
		$bar_width = 500;
		$content = '';
		foreach ($rows as $index => $row)
		{
			$value = isset($row['value']) && is_numeric($row['value']) ? max(0, (float) $row['value']) : 0;
			$y = 198 + ($index * 28);
			$content .= $this->text(42, $y + 11, $this->fit_text(isset($row['label']) ? $row['label'] : '', 205, 7), 'F1', 7, '343A40');
			$content .= $this->rect($bar_x, $y, $bar_width, 13, 'F2ECE7');
			if ($value > 0)
			{
				$content .= $this->rect($bar_x, $y, $bar_width * $value / $maximum, 13, '98283B');
			}
			$content .= $this->text($bar_x + $bar_width + 8, $y + 10, number_format($value, 0), 'F2', 7, '343A40');
		}
		return $content;
	}

	protected function render_data_table($definition, $rows, $top, $show_empty_message)
	{
		$columns = isset($definition['columns']) && is_array($definition['columns']) ? $definition['columns'] : array();
		$available_width = $this->page_width - 64;
		$width_total = 0;
		foreach ($columns as $column)
		{
			$width_total += max(1, (float) $column['width']);
		}
		if ($width_total <= 0)
		{
			throw new RuntimeException('The analytics chart export has no table columns.');
		}
		$scale = $available_width / $width_total;
		$content = $this->text(32, $top - 8, 'CHART DATA', 'F2', 7.5, '651B2A');
		$header_top = $top;
		$content .= $this->rect(32, $header_top, $available_width, 18, '651B2A');
		$x = 32;
		foreach ($columns as $column)
		{
			$width = (float) $column['width'] * $scale;
			$content .= $this->text($x + 5, $header_top + 12, $this->fit_text($column['label'], $width - 10, 6), 'F2', 6, 'FFFFFF');
			$x += $width;
		}
		if (empty($rows))
		{
			if ($show_empty_message)
			{
				$content .= $this->rect(32, $header_top + 18, $available_width, 25, 'FCFAF8');
				$content .= $this->text(40, $header_top + 34, $this->fit_text($this->option($definition, 'empty_message', 'No records are available for this period.'), $available_width - 16, 7), 'F1', 7, '6B7280');
			}
			return $content;
		}

		foreach ($rows as $row_index => $row)
		{
			$row_top = $header_top + 18 + ($row_index * 14);
			$content .= $this->rect(32, $row_top, $available_width, 14, $row_index % 2 === 0 ? 'FAF8F5' : 'FFFFFF');
			$x = 32;
			foreach ($columns as $column)
			{
				$width = (float) $column['width'] * $scale;
				$value = isset($row[$column['field']]) ? (string) $row[$column['field']] : '';
				$content .= $this->text($x + 5, $row_top + 9.5, $this->fit_text($value, $width - 10, 5.8), 'F1', 5.8, '343A40');
				$x += $width;
			}
		}
		return $content;
	}
}
