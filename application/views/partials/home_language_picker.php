<?php
$picker_variant = isset($picker_variant) && in_array($picker_variant, array('topbar', 'drawer', 'admin', 'resident'), TRUE)
	? $picker_variant
	: 'topbar';
$picker_id = isset($picker_id) ? preg_replace('/[^A-Za-z0-9]/', '', (string) $picker_id) : 'Picker';
$picker_id = $picker_id !== '' ? $picker_id : 'Picker';
$language_options_id = 'homeLanguageOptions' . $picker_id;
?>
<div class="home-language-picker home-language-picker--<?php echo html_escape($picker_variant); ?>" data-home-language-picker>
	<button class="home-language-picker__trigger" type="button" data-home-language-trigger aria-haspopup="listbox" aria-expanded="false" aria-controls="<?php echo html_escape($language_options_id); ?>">
		<svg class="home-language-picker__globe" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/></svg>
		<span class="home-language-picker__copy">
			<span class="home-language-picker__label" data-home-language-label>Language</span>
			<span class="home-language-picker__current" data-home-language-current>English</span>
		</span>
		<svg class="home-language-picker__chevron" viewBox="0 0 20 20" aria-hidden="true" fill="none"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
	</button>
	<div class="home-language-picker__menu" id="<?php echo html_escape($language_options_id); ?>" role="listbox" aria-label="Choose language" hidden>
		<button class="home-language-picker__option" type="button" role="option" data-home-language-option="en" aria-selected="true" tabindex="0">
			<span>English</span>
			<svg class="home-language-picker__check" viewBox="0 0 20 20" aria-hidden="true" fill="none"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>
		<button class="home-language-picker__option" type="button" role="option" data-home-language-option="tl" aria-selected="false" tabindex="-1">
			<span>Tagalog</span>
			<svg class="home-language-picker__check" viewBox="0 0 20 20" aria-hidden="true" fill="none"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>
		<button class="home-language-picker__option" type="button" role="option" data-home-language-option="war" aria-selected="false" tabindex="-1">
			<span>Waray-Waray</span>
			<svg class="home-language-picker__check" viewBox="0 0 20 20" aria-hidden="true" fill="none"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
		</button>
	</div>
	<select class="home-language-picker__native" data-home-language-select aria-label="Choose language" aria-hidden="true" tabindex="-1" hidden>
		<option value="en">English</option>
		<option value="tl">Tagalog</option>
		<option value="war">Waray-Waray</option>
	</select>
</div>
