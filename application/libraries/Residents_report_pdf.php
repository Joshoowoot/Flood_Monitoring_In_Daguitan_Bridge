<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Residents_report_pdf
{
	protected $page_width = 792;
	protected $page_height = 612;
	protected $margin = 32;
	protected $row_height = 16;
	protected $rows_per_page = 20;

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

		$page_count = max(1, (int) ceil(count($rows) / $this->rows_per_page));
		$pages = array();
		for ($page_index = 0; $page_index < $page_count; $page_index++)
		{
			$page_rows = array_slice($rows, $page_index * $this->rows_per_page, $this->rows_per_page);
			$pages[] = $this->render_page($page_rows, $rows, $page_index + 1, $page_count, $options);
		}

		return $this->assemble_pdf($pages, $logo_data, $logo_info[0], $logo_info[1]);
	}

	protected function render_page($rows, $all_rows, $page_number, $page_count, $options)
	{
		$content = "q\n";
		$content .= $this->image(32, 18, 50, 50);
		$content .= $this->text(94, 27, 'REPUBLIC OF THE PHILIPPINES', 'F1', 7.5, '4B5563');
		$content .= $this->text(94, 41, 'PROVINCE OF LEYTE | MUNICIPALITY OF DULAG', 'F2', 8.5, '202124');
		$content .= $this->text(94, 55, 'MUNICIPAL DISASTER RISK REDUCTION AND MANAGEMENT OFFICE', 'F2', 8, '202124');
		$content .= $this->text(94, 69, 'Daguitan Monitor | Community Accounts', 'F1', 7.5, '4B5563');
		$content .= $this->line(32, 83, 760, 83, '7A1E2C', 1.5);

		$content .= $this->text(32, 105, 'REGISTERED RESIDENTS DIRECTORY', 'F2', 14, '651B2A');
		$content .= $this->text(535, 105, $this->fit_text('Generated: ' . $this->option($options, 'generated', date('F j, Y g:i:s A')), 225, 7), 'F1', 7, '6B7280');
		$content .= $this->text(32, 122, $this->fit_text('Filters: ' . $this->option($options, 'filters', 'All resident accounts'), 720, 7.5), 'F1', 7.5, '343A40');
		$content .= $this->text(32, 136, 'Official account directory | Personal contact information - handle in accordance with office policy', 'F1', 6.5, '6B7280');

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
			$content .= $this->rect($x, 148, 174, 40, 'F8F5F0');
			$content .= $this->text($x + 9, 164, $metric[0], 'F1', 6.5, '6B7280');
			$content .= $this->text($x + 9, 180, $metric[1], 'F2', 10, '343A40');
			$x += 184;
		}

		$columns = array(
			array('Resident name', 110),
			array('Mobile', 76),
			array('Barangay', 100),
			array('Username', 76),
			array('Registered', 93),
			array('Last sign-in', 105),
			array('Sign-ins', 54),
			array('SMS status', 88),
		);
		$header_top = 198;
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

		$content .= $this->line(32, 570, 760, 570, 'D6D0C8', 0.7);
		$content .= $this->text(32, 588, 'Daquitan Monitor | MDRRMO Dulag resident records', 'F1', 7, '6B7280');
		$content .= $this->text(660, 588, 'Page ' . $page_number . ' of ' . $page_count, 'F1', 7, '6B7280');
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
