<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Community_reports_report_pdf extends Residents_report_pdf
{
	protected $page_width = 595.28;
	protected $page_height = 841.89;

	public function render($rows, $options = array())
	{
		$logos = $this->load_report_logos();
		$options['logos'] = $logos;
		$page_specs = array();
		foreach ($rows as $row)
		{
			foreach ($this->paginate_narrative($row) as $page_index => $events)
			{
				$page_specs[] = array(
					'row' => $row,
					'events' => $events,
					'continuation' => $page_index > 0,
				);
			}
		}
		if (empty($page_specs))
		{
			$page_specs[] = array('row' => NULL, 'events' => array(), 'continuation' => FALSE);
		}
		$page_count = count($page_specs);
		$pages = array();
		foreach ($page_specs as $page_index => $page_spec)
		{
			$page_rows = $page_spec['row'] === NULL ? array() : array($page_spec['row']);
			$pages[] = $this->render_page(
				$page_rows,
				$rows,
				$page_index + 1,
				$page_count,
				$options,
				$page_spec['events'],
				$page_spec['continuation']
			);
		}
		return $this->assemble_pdf($pages, $logos);
	}

	protected function render_page($rows, $all_rows, $page_number, $page_count, $options, $narrative_events = array(), $continuation = FALSE)
	{
		$content = "q\n";
		if ($continuation)
		{
			$row = $rows[0];
			$content .= $this->render_letterhead($options['logos'], 'Daguitan Bridge Flood Monitoring Station');
			$content .= $this->render_document_metadata(
				'COMMUNITY REPORT #' . (int) $row['id'] . ' · CONTINUED',
				'Continuation of resident observations and MDRRMO follow-up.',
				$this->option($options, 'reporting_period', 'All matching reports'),
				$options
			);
			$content .= $this->render_narrative_events($narrative_events, 194);
			$content .= $this->render_report_footer($page_number, $page_count, $options);
			$content .= "Q\n";
			return $content;
		}

		$content .= $this->render_letterhead($options['logos'], 'Daguitan Bridge Flood Monitoring Station');
		$content .= $this->render_document_metadata(
			'COMMUNITY FLOOD AND HAZARD REPORT',
			'Resident observations for review; not a verified field inspection.',
			$this->option($options, 'reporting_period', 'All matching reports through ' . $this->option($options, 'generated', date('Y-m-d'))),
			$options
		);

		$summary = $this->summarize_reports($all_rows);
		$metrics = array(
			array('Reports included', number_format($summary['total'])),
			array('Most reported issue', $this->fit_text($summary['top_type'], 244, 14, 'F2')),
			array('Awaiting / under review', number_format($summary['pending'])),
			array('Resolved', number_format($summary['resolved'])),
		);
		foreach ($metrics as $index => $metric)
		{
			$x = 32 + (($index % 2) * 270);
			$top = 184 + ((int) floor($index / 2) * 50);
			$content .= $this->rect($x, $top, 260, 44, 'F8F5F0');
			$content .= $this->text($x + 8, $top + 17, $this->fit_text($metric[0], 244, 12), 'F1', 12, '6B7280');
			$content .= $this->text($x + 8, $top + 36, $this->fit_text($metric[1], 244, 14, 'F2'), 'F2', 14, '343A40');
		}

		if (empty($rows))
		{
			$content .= $this->rect(32, 292, $this->page_width - 64, 42, 'FAF8F5');
			$content .= $this->text(42, 317, 'No community reports match the selected filters.', 'F1', 12, '4B5563');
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

			$content .= $this->rect(32, 292, $this->page_width - 64, 28, '651B2A');
			$content .= $this->text(40, 312, 'REPORT #' . $report_id . '  |  ' . $this->fit_text($type, 270, 14, 'F2'), 'F2', 14, 'FFFFFF');
			$content .= $this->text(430, 312, $this->fit_text(strtoupper($status), 125, 14, 'F2'), 'F2', 14, 'FFFFFF');

			$content .= $this->text(40, 344, 'Barangay: ' . $this->fit_text(isset($row['barangay']) ? $row['barangay'] : 'Not specified', 465, 14, 'F2'), 'F2', 14, '343A40');
			$content .= $this->text(40, 363, 'Submitted: ' . $created_label, 'F1', 12, '343A40');
			$content .= $this->text(40, 382, 'Location: ' . $this->fit_text(isset($row['landmark']) ? $row['landmark'] : 'Not specified', 465, 12), 'F1', 12, '343A40');
			$content .= $this->text(40, 401, 'Submitted by: ' . $this->fit_text($reporter, 465, 12), 'F1', 12, '343A40');
			$content .= $this->text(40, 420, ! empty($row['has_photo']) ? 'Photo attached: Yes' : 'Photo attached: No', 'F1', 12, '6B7280');

			$content .= $this->render_narrative_events($narrative_events, 473);
		}

		$content .= $this->render_report_footer($page_number, $page_count, $options);
		$content .= "Q\n";
		return $content;
	}

	protected function paginate_narrative($row)
	{
		$description = isset($row['description']) ? $row['description'] : '';
		$note = isset($row['admin_note']) && trim((string) $row['admin_note']) !== ''
			? $row['admin_note']
			: 'No follow-up message recorded.';
		$note_lines = $this->wrap_pdf_text($note, 72);
		if ( ! empty($row['reviewed_by']))
		{
			$note_lines = array_merge($note_lines, $this->wrap_pdf_text('Last updated by: ' . $row['reviewed_by'], 72));
		}
		$sections = array(
			array('heading' => 'RESIDENT OBSERVATION', 'lines' => $this->wrap_pdf_text($description, 72)),
			array('heading' => 'MDRRMO FOLLOW-UP', 'lines' => $note_lines),
		);
		$pages = array(array());
		$page_index = 0;
		$remaining = 277;
		foreach ($sections as $section)
		{
			$line_index = 0;
			while ($line_index < count($section['lines']))
			{
				if ($remaining < 38)
				{
					$page_index++;
					$pages[$page_index] = array();
					$remaining = 540;
				}
				$heading = $section['heading'] . ($line_index > 0 ? ' (CONTINUED)' : '');
				$pages[$page_index][] = array('type' => 'heading', 'text' => $heading);
				$remaining -= 22;
				while ($line_index < count($section['lines']) && $remaining >= 16)
				{
					$pages[$page_index][] = array('type' => 'body', 'text' => $section['lines'][$line_index]);
					$remaining -= 16;
					$line_index++;
				}
				if ($line_index < count($section['lines']))
				{
					$page_index++;
					$pages[$page_index] = array();
					$remaining = 540;
				}
			}
		}
		return $pages;
	}

	protected function render_narrative_events($events, $top)
	{
		$content = '';
		foreach ($events as $event)
		{
			if ($event['type'] === 'heading')
			{
				$content .= $this->rect(32, $top, $this->page_width - 64, 23, 'F1EEE9');
				$content .= $this->text(40, $top + 17, $event['text'], 'F2', 14, '651B2A');
				$top += 22;
			}
			else
			{
				$content .= $this->text(40, $top + 13, $event['text'], 'F1', 12, '343A40');
				$top += 16;
			}
		}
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
