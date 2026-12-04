<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . DIRECTORY_SEPARATOR . 'Report_pdf_base.php';

class Residents_report_pdf extends Report_pdf_base
{
	protected $row_height = 16;
	protected $rows_per_page = 16;

	public function render($rows, $options = array())
	{
		$logos = $this->load_report_logos();
		$options['logos'] = $logos;
		$page_count = max(1, (int) ceil(count($rows) / $this->rows_per_page));
		$pages = array();
		for ($page_index = 0; $page_index < $page_count; $page_index++)
		{
			$page_rows = array_slice($rows, $page_index * $this->rows_per_page, $this->rows_per_page);
			$pages[] = $this->render_page($page_rows, $rows, $page_index + 1, $page_count, $options);
		}

		return $this->assemble_pdf($pages, $logos);
	}

	protected function render_page($rows, $all_rows, $page_number, $page_count, $options)
	{
		$content = "q\n";
		$content .= $this->render_letterhead($options['logos'], 'Daguitan Bridge Flood Monitoring Station');
		$content .= $this->render_document_metadata(
			'REGISTERED RESIDENTS DIRECTORY',
			'Administrative account snapshot. Personal contact information; handle in accordance with office policy.',
			$this->option($options, 'reporting_period', 'As of ' . $this->option($options, 'generated', date('Y-m-d'))),
			$options
		);

		$summary = $this->summarize_rows($all_rows);
		$metrics = array(
			array('Residents listed', number_format($summary['count'])),
			array('SMS contact ready', number_format($summary['phone_count'])),
			array('Missing mobile number', number_format($summary['missing_phone_count'])),
			array('With sign-in record', number_format($summary['signed_in_count'])),
		);
		$x = 32;
		foreach ($metrics as $metric)
		{
			$content .= $this->rect($x, 168, 187, 38, 'F8F5F0');
			$content .= $this->text($x + 9, 183, $metric[0], 'F1', 6.5, '6B7280');
			$content .= $this->text($x + 9, 199, $metric[1], 'F2', 10, '343A40');
			$x += 197;
		}

		$columns = array(
			array('Resident name', 125),
			array('Mobile', 82),
			array('Barangay', 102),
			array('Username', 82),
			array('Registered', 96),
			array('Last sign-in', 118),
			array('Sign-ins', 66),
			array('SMS status', 107),
		);
		$header_top = 216;
		$content .= $this->rect($this->margin, $header_top, $this->page_width - (2 * $this->margin), 21, '651B2A');
		$x = $this->margin;
		foreach ($columns as $column)
		{
			$content .= $this->text($x + 5, $header_top + 14, $column[0], 'F2', 6.6, 'FFFFFF');
			$x += $column[1];
		}

		$body_top = $header_top + 21;
		if (empty($rows))
		{
			$content .= $this->rect($this->margin, $body_top, $this->page_width - (2 * $this->margin), 30, 'FAF8F5');
			$content .= $this->text($this->margin + 8, $body_top + 19, 'No resident accounts match the selected filters.', 'F1', 8, '4B5563');
		}
		else
		{
			foreach ($rows as $index => $row)
			{
				$row_top = $body_top + ($index * $this->row_height);
				$fill = ($index % 2 === 0) ? 'FAF8F5' : 'FFFFFF';
				$content .= $this->rect($this->margin, $row_top, $this->page_width - (2 * $this->margin), $this->row_height, $fill);
				$values = array(
					isset($row['name']) ? $row['name'] : '—',
					isset($row['phone']) && $row['phone'] !== '' ? $row['phone'] : '—',
					isset($row['barangay']) && $row['barangay'] !== '' ? $row['barangay'] : 'Not specified',
					isset($row['username']) ? $row['username'] : '—',
					$this->format_date(isset($row['created_at']) ? $row['created_at'] : '', FALSE),
					$this->format_date(isset($row['last_login_at_display']) ? $row['last_login_at_display'] : '', TRUE),
					isset($row['login_count']) ? (string) (int) $row['login_count'] : '0',
					! empty($row['phone']) ? 'Ready' : 'No phone',
				);
				$x = $this->margin;
				foreach ($columns as $column_index => $column)
				{
					$content .= $this->text($x + 5, $row_top + 10.5, $this->fit_text($values[$column_index], $column[1] - 10, 6.7), 'F1', 6.7, '343A40');
					$x += $column[1];
				}
				$content .= $this->line($this->margin, $row_top + $this->row_height, $this->page_width - $this->margin, $row_top + $this->row_height, 'E5E0D9', 0.35);
			}
		}

		if ($page_number === $page_count)
		{
			$content .= $this->render_signature_block(500);
		}
		$content .= $this->render_report_footer($page_number, $page_count, $options);
		$content .= "Q\n";
		return $content;
	}

	protected function summarize_rows($rows)
	{
		$summary = array('count' => count($rows), 'phone_count' => 0, 'missing_phone_count' => 0, 'signed_in_count' => 0);
		foreach ($rows as $row)
		{
			if ( ! empty($row['phone']))
			{
				$summary['phone_count']++;
			}
			else
			{
				$summary['missing_phone_count']++;
			}
			if (isset($row['login_count']) && (int) $row['login_count'] > 0)
			{
				$summary['signed_in_count']++;
			}
		}
		return $summary;
	}

	protected function format_date($value, $include_time)
	{
		$value = trim((string) $value);
		if ($value === '' || $value === '—')
		{
			return '—';
		}
		$timestamp = strtotime($value);
		if ($timestamp === FALSE)
		{
			return $value;
		}
		return date($include_time ? 'M j, Y g:i A' : 'M j, Y', $timestamp);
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
		$y = $this->page_height - $top;
		return $this->rgb($color) . " rg\nBT\n/" . $font . ' ' . $size . " Tf\n1 0 0 1 " . $x . ' ' . $y . " Tm\n(" . $this->escape_text($text) . ") Tj\nET\n";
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
		$text = $this->pdf_text($text);
		return str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $text);
	}

	protected function fit_text($text, $width, $font_size)
	{
		$text = preg_replace('/[\r\n\t]+/', ' ', (string) $text);
		$max_chars = max(1, (int) floor($width / ($font_size * 0.55)));
		if (function_exists('mb_strlen') && function_exists('mb_substr'))
		{
			return mb_strlen($text, 'UTF-8') > $max_chars
				? mb_substr($text, 0, max(1, $max_chars - 3), 'UTF-8') . '...'
				: $text;
		}
		$characters = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
		if ($characters === FALSE)
		{
			$characters = str_split($text);
		}
		return count($characters) > $max_chars
			? implode('', array_slice($characters, 0, max(1, $max_chars - 3))) . '...'
			: $text;
	}

	protected function pdf_text($text)
	{
		$text = preg_replace('/[\r\n\t]+/', ' ', (string) $text);
		if (function_exists('iconv'))
		{
			$converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
			if ($converted !== FALSE)
			{
				$text = $converted;
			}
		}
		return preg_replace('/[^\x20-\xFF]/', '?', $text);
	}

	protected function option($options, $key, $default)
	{
		return isset($options[$key]) ? (string) $options[$key] : $default;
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
