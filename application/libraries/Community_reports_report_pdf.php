<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Community_reports_report_pdf extends Residents_report_pdf
{
	protected $page_width = 595.28;
	protected $page_height = 841.89;
	protected $rows_per_page = 1;

	protected function render_page($rows, $all_rows, $page_number, $page_count, $options)
	{
		$content = "q\n";
		$content .= $this->render_letterhead($options['logos'], 'Daguitan Bridge Flood Monitoring Station');
		$content .= $this->render_document_metadata(
			'COMMUNITY FLOOD AND HAZARD REPORT',
			'Resident-submitted observations for administrative review; not a verified field inspection.',
			$this->option($options, 'reporting_period', 'All matching reports through ' . $this->option($options, 'generated', date('Y-m-d'))),
			$options
		);

		$summary = $this->summarize_reports($all_rows);
		$metrics = array(
			array('Reports included', number_format($summary['total'])),
			array('Most reported issue', $this->fit_text($summary['top_type'], 108, 7.2)),
			array('Awaiting / under review', number_format($summary['pending'])),
			array('Resolved', number_format($summary['resolved'])),
		);
		$x = 32;
		foreach ($metrics as $metric)
		{
			$content .= $this->rect($x, 168, 126, 38, 'F8F5F0');
			$content .= $this->text($x + 7, 183, $this->fit_text($metric[0], 112, 6), 'F1', 6, '6B7280');
			$content .= $this->text($x + 7, 199, $this->fit_text($metric[1], 112, 8.5), 'F2', 8.5, '343A40');
			$x += 135;
		}

		if (empty($rows))
		{
			$content .= $this->rect(32, 216, $this->page_width - 64, 42, 'FAF8F5');
			$content .= $this->text(42, 241, 'No community reports match the selected filters.', 'F1', 8.5, '4B5563');
		}
		else
		{
			$row = $rows[0];
			$report_id = isset($row['id']) ? (int) $row['id'] : 0;
			$type = isset($row['type_label']) ? $row['type_label'] : 'Community report';
			$status = isset($row['status_label']) ? $row['status_label'] : 'Received';
			$reporter = ! empty($row['reporter_name'])
				? $row['reporter_name']
				: (isset($row['reporter_username']) && $row['reporter_username'] !== '' ? $row['reporter_username'] : 'Not provided');
			$created_at = isset($row['created_at']) ? $row['created_at'] : '';
			$created_timestamp = $created_at !== '' ? strtotime($created_at) : FALSE;
			$created_label = $created_timestamp === FALSE ? 'Not recorded' : date('F j, Y g:i A', $created_timestamp);

			$content .= $this->rect(32, 216, $this->page_width - 64, 25, '651B2A');
			$content .= $this->text(40, 233, 'REPORT #' . $report_id . '  |  ' . $this->fit_text($type, 395, 8), 'F2', 8, 'FFFFFF');
			$content .= $this->text(442, 233, $this->fit_text('STATUS: ' . strtoupper($status), 110, 6.5), 'F2', 6.5, 'FFFFFF');

			$content .= $this->text(40, 258, 'Barangay: ' . $this->fit_text(isset($row['barangay']) ? $row['barangay'] : 'Not specified', 465, 7.5), 'F2', 7.5, '343A40');
			$content .= $this->text(40, 274, 'Submitted: ' . $created_label, 'F1', 7.5, '343A40');
			$content .= $this->text(40, 290, 'Location: ' . $this->fit_text(isset($row['landmark']) ? $row['landmark'] : 'Not specified', 465, 7.5), 'F1', 7.5, '343A40');
			$content .= $this->text(40, 306, 'Submitted by: ' . $this->fit_text($reporter, 465, 7.5), 'F1', 7.5, '343A40');
			$content .= $this->text(40, 322, ! empty($row['has_photo']) ? 'Photo attached: Yes' : 'Photo attached: No', 'F1', 7, '6B7280');

			$description = isset($row['description']) ? $row['description'] : '';
			$description_lines = $this->wrap_pdf_text($description, 115);
			$content .= $this->rect(32, 332, $this->page_width - 64, 18, 'F1EEE9');
			$content .= $this->text(40, 345, 'RESIDENT OBSERVATION', 'F2', 7, '651B2A');
			$line_top = 361;
			foreach ($description_lines as $line)
			{
				$content .= $this->text(40, $line_top, $line, 'F1', 7.3, '343A40');
				$line_top += 10;
			}

			$note_top = $line_top + 5;
			$content .= $this->rect(32, $note_top, $this->page_width - 64, 18, 'F1EEE9');
			$content .= $this->text(40, $note_top + 13, 'MDRRMO FOLLOW-UP', 'F2', 7, '651B2A');
			$note = isset($row['admin_note']) && trim((string) $row['admin_note']) !== ''
				? $row['admin_note']
				: 'No follow-up message recorded.';
			$note_lines = $this->wrap_pdf_text($note, 115);
			$line_top = $note_top + 29;
			foreach ($note_lines as $line)
			{
				$content .= $this->text(40, $line_top, $line, 'F1', 7.3, '343A40');
				$line_top += 10;
			}
			if ( ! empty($row['reviewed_by']))
			{
				$content .= $this->text(40, $line_top + 2, $this->fit_text('Last updated by: ' . $row['reviewed_by'], 700, 7), 'F1', 7, '6B7280');
			}
		}

		$content .= $this->render_report_footer($page_number, $page_count, $options);
		$content .= "Q\n";
		return $content;
	}

	protected function summarize_reports($rows)
	{
		$summary = array('total' => count($rows), 'pending' => 0, 'resolved' => 0, 'top_type' => 'None');
		$type_counts = array();
		foreach ($rows as $row)
		{
			$status = isset($row['status']) ? $row['status'] : '';
			if ($status === 'received' || $status === 'reviewing')
			{
				$summary['pending']++;
			}
			if ($status === 'resolved')
			{
				$summary['resolved']++;
			}
			$type = isset($row['type_label']) ? (string) $row['type_label'] : 'Community report';
			$type_counts[$type] = isset($type_counts[$type]) ? $type_counts[$type] + 1 : 1;
		}
		if ($type_counts)
		{
			arsort($type_counts);
			$summary['top_type'] = key($type_counts) . ' (' . reset($type_counts) . ')';
		}
		return $summary;
	}

	protected function wrap_pdf_text($text, $max_chars)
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
		$text = trim(preg_replace('/\s+/', ' ', $text));
		if ($text === '')
		{
			return array('Not provided.');
		}
		return explode("\n", wordwrap($text, (int) $max_chars, "\n", TRUE));
	}
}
