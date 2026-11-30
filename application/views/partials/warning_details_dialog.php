<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<dialog class="warning-details" id="warningDetails" aria-labelledby="warningDetailsTitle" aria-describedby="warningDetailsRange warningDetailsCommunityIntro">
	<div class="warning-details__head">
		<div class="warning-details__heading">
			<p class="card-kicker" id="warningDetailsLevel">Flood warning level</p>
			<h3 id="warningDetailsTitle">Water-level details</h3>
		</div>
		<button class="warning-details__close" type="button" aria-label="Close water-level details" autofocus>
			<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>
		</button>
	</div>
	<div class="warning-details__overview">
		<div class="warning-details__range-card">
			<span class="warning-details__eyebrow">Threshold range</span>
			<p class="warning-details__range" id="warningDetailsRange"></p>
		</div>
		<p class="warning-details__reading">
			<span>Current water level</span>
			<strong id="warningDetailsCurrent">—</strong>
		</p>
	</div>
	<div class="warning-details__meter" id="warningDetailsMeter" role="meter" aria-label="Current water level" aria-valuemin="0" aria-valuenow="0" aria-valuemax="3">
		<p class="warning-details__eyebrow">Water level compared with thresholds</p>
		<div class="warning-details__track">
			<span class="warning-details__zones" aria-hidden="true"></span>
			<span class="warning-details__marker" id="warningDetailsMarker" aria-hidden="true"></span>
		</div>
		<div class="warning-details__labels" aria-hidden="true">
			<span>0 m</span>
			<span>Advisory <strong id="warningDetailsYellow">—</strong></span>
			<span>Critical <strong id="warningDetailsRed">—</strong></span>
		</div>
	</div>
	<section class="warning-details__community" aria-labelledby="warningDetailsCommunityTitle">
		<div class="warning-details__community-heading">
			<span class="warning-details__community-icon" aria-hidden="true">
				<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2.8 19a1.4 1.4 0 0 0 1.2 2.1h16a1.4 1.4 0 0 0 1.2-2.1L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg>
			</span>
			<div>
				<p class="warning-details__eyebrow">Community guidance</p>
				<h4 id="warningDetailsCommunityTitle">What this may mean for your community</h4>
			</div>
		</div>
		<p id="warningDetailsCommunityIntro"></p>
		<div class="warning-details__guidance">
			<div class="warning-details__guidance-card">
				<h5>
					<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 2.8 19a1.4 1.4 0 0 0 1.2 2.1h16a1.4 1.4 0 0 0 1.2-2.1L12 3Z"/><path d="M12 9v4m0 3h.01"/></svg>
					Possible effects
				</h5>
				<ul id="warningDetailsEffects"></ul>
			</div>
			<div class="warning-details__guidance-card warning-details__guidance-card--action">
				<h5>
					<svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/><path d="M21 12v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h10"/></svg>
					What you can do
				</h5>
				<ul id="warningDetailsActions"></ul>
			</div>
		</div>
	</section>
	<p class="warning-details__note">These are general possibilities based on the river-level threshold. Local conditions can vary; follow official MDRRMO and barangay advisories.</p>
</dialog>
