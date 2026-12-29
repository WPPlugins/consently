(function ($) {
	'use strict';

	var config = window.consentlyAdmin || {};
	var pollTimer = null;

	/* ======================================================================
	   Utility Functions
	   ====================================================================== */

	/**
	 * Perform an AJAX POST request with the nonce included.
	 *
	 * @param {string}   action   The WordPress AJAX action name.
	 * @param {Object}   data     Additional POST data.
	 * @param {Function} callback Receives the parsed response.
	 */
	function ajaxPost(action, data, callback) {
		data = data || {};
		data.action = action;
		data.nonce = config.nonce;

		$.post(config.ajaxUrl, data, function (response) {
			if (typeof callback === 'function') {
				callback(response);
			}
		}).fail(function () {
			if (typeof callback === 'function') {
				callback({
					success: false,
					data: { message: config.strings && config.strings.error ? config.strings.error : 'An error occurred.' }
				});
			}
		});
	}

	/**
	 * Escape HTML entities in a string.
	 *
	 * @param {string} text Raw string.
	 * @return {string} HTML-safe string.
	 */
	function escapeHtml(text) {
		var div = document.createElement('div');
		div.appendChild(document.createTextNode(text));
		return div.innerHTML;
	}

	/* ======================================================================
	   Tab Navigation
	   ====================================================================== */

	/**
	 * Activate a tab by name.
	 *
	 * @param {string} tabName The data-tab value to activate.
	 */
	function activateTab(tabName) {
		// Update tab links.
		$('.consently-wrap .nav-tab').removeClass('nav-tab-active');
		$('.consently-wrap .nav-tab[data-tab="' + tabName + '"]').addClass('nav-tab-active');

		// Show/hide tab panels.
		$('.consently-tab-content').removeClass('active');
		$('#consently-tab-' + tabName).addClass('active');

		// Persist in URL hash (without scrolling).
		if (history.replaceState) {
			history.replaceState(null, null, '#' + tabName);
		}
	}

	/**
	 * Determine the initial tab from URL hash or default to 'dashboard'.
	 */
	function initTabs() {
		var hash = window.location.hash.replace('#', '');
		var params = new URLSearchParams(window.location.search);
		var tabParam = params.get('tab') || '';
		var validTabs = [];

		$('.consently-wrap .nav-tab').each(function () {
			var tab = $(this).data('tab');
			if (tab) {
				validTabs.push(tab);
			}
		});

		// Query parameter takes priority, then hash, then default to first tab.
		var target = tabParam || hash;

		if (target && validTabs.indexOf(target) !== -1) {
			activateTab(target);
		} else if (validTabs.length > 0) {
			activateTab(validTabs[0]);
		}
	}

	// Tab click handler.
	$(document).on('click', '.consently-wrap .nav-tab', function (e) {
		e.preventDefault();
		var tabName = $(this).data('tab');
		if (tabName) {
			activateTab(tabName);
		}
	});

	/* ======================================================================
	   Connect / Disconnect
	   ====================================================================== */

	// Connect button.
	$(document).on('click', '#consently-connect-btn', function () {
		var $btn = $(this);
		var $input = $('#consently-api-key-input');
		var $error = $('#consently-connect-error');
		var apiKey = $input.val().trim();

		if (!apiKey) {
			$error.find('p').text(config.strings && config.strings.error ? config.strings.error : 'Please enter your API key.');
			$error.show();
			$input.focus();
			return;
		}

		// Loading state.
		$btn.prop('disabled', true);
		$btn.data('original-text', $btn.text());
		$btn.text(config.strings && config.strings.connecting ? config.strings.connecting : 'Connecting...');
		$error.hide();

		ajaxPost('consently_connect', { api_key: apiKey }, function (response) {
			if (response.success) {
				// Reload to reflect connected state.
				window.location.reload();
			} else {
				var message = response.data && response.data.message ? response.data.message : config.strings.failed;
				$error.find('p').text(message);
				$error.show();
				$btn.prop('disabled', false);
				$btn.text($btn.data('original-text'));
			}
		});
	});

	// Disconnect button.
	$(document).on('click', '#consently-disconnect-btn', function () {
		var confirmMsg = config.strings && config.strings.confirmDisconnect
			? config.strings.confirmDisconnect
			: 'Are you sure you want to disconnect?';

		if (!window.confirm(confirmMsg)) {
			return;
		}

		var $btn = $(this);
		$btn.prop('disabled', true);
		$btn.data('original-text', $btn.text());
		$btn.text(config.strings && config.strings.disconnecting ? config.strings.disconnecting : 'Disconnecting...');

		ajaxPost('consently_disconnect', {}, function (response) {
			if (response.success) {
				window.location.reload();
			} else {
				$btn.prop('disabled', false);
				$btn.text($btn.data('original-text'));
			}
		});
	});

	// Re-enter key button: show the connect form, hide the connected state.
	$(document).on('click', '#consently-reenter-key-btn', function () {
		$('.consently-connected-state').hide();
		$('.consently-connect-form-wrapper').show();
		$('#consently-api-key-input').val('').focus();
		$('#consently-connect-error').hide();
	});

	// Cancel re-enter: go back to connected state view.
	$(document).on('click', '#consently-cancel-reenter-btn', function () {
		$('.consently-connect-form-wrapper').hide();
		$('.consently-connected-state').show();
	});

	// Allow Enter key to submit the connect form.
	$(document).on('keypress', '#consently-api-key-input', function (e) {
		if (e.which === 13) {
			e.preventDefault();
			$('#consently-connect-btn').trigger('click');
		}
	});

	/* ======================================================================
	   Settings (AJAX submission)
	   ====================================================================== */

	$(document).on('submit', '#consently-settings-form', function (e) {
		e.preventDefault();

		var $form = $(this);
		var $btn = $form.find('#consently-save-settings');
		var $status = $('#consently-save-status');
		var originalText = $btn.text();

		$btn.prop('disabled', true).text(config.strings.saving || 'Saving...');
		$status.empty().removeClass('consently-save-success consently-save-error').hide();

		ajaxPost('consently_save_settings', {
			test_mode: $form.find('#consently_test_mode').is(':checked') ? '1' : '0',
			skip_admins: $form.find('#consently_skip_admins').is(':checked') ? '1' : '0',
			auto_scan: $form.find('#consently_auto_scan').is(':checked') ? '1' : '0',
			admin_bar_count: $form.find('#consently_admin_bar_count').is(':checked') ? '1' : '0',
			gcm_enabled: $form.find('#consently_gcm_enabled').is(':checked') ? '1' : '0',
			wp_consent_api: $form.find('#consently_wp_consent_api').is(':checked') ? '1' : '0'
		}, function (response) {
			$btn.prop('disabled', false).text(originalText);

			if (response.success) {
				$status
					.text(config.strings.saved || 'Settings saved!')
					.addClass('consently-save-success')
					.show();
			} else {
				var message = (response.data && response.data.message)
					? response.data.message
					: (config.strings.saveFailed || 'Failed to save settings.');
				$status
					.text(message)
					.addClass('consently-save-error')
					.show();
			}

			setTimeout(function () {
				$status.fadeOut(300, function () {
					$(this).empty().removeClass('consently-save-success consently-save-error');
				});
			}, 4000);
		});
	});

	/* ======================================================================
	   Sync Remote Config
	   ====================================================================== */

	$(document).on('click', '#consently-sync-config', function () {
		var $btn = $(this);
		var $output = $('#consently-remote-config');
		var $status = $('#consently-sync-status');

		$btn.prop('disabled', true);
		$btn.data('original-text', $btn.text());
		$btn.text(config.strings && config.strings.syncing ? config.strings.syncing : 'Syncing...');
		$status.empty().removeClass('notice-success notice-error').hide();

		ajaxPost('consently_sync_config', {}, function (response) {
			$btn.prop('disabled', false);
			$btn.text($btn.data('original-text'));

			if (response.success) {
				var d = response.data || {};

				// Banner ID.
				var bannerId = d.banner_id || '';
				$('#consently-remote-banner-id').html(
					bannerId ? '<code>' + escapeHtml(bannerId) + '</code>' : '<em>Not set</em>'
				);

				// Registered domains — the addresses where consent can be recorded.
				var dom = d.domains || {};
				var $domains = $('#consently-remote-domains');
				var known = dom.known || [];
				var registered = dom.registered || [];
				var html = '';

				if (known.length > 0) {
					html += '<ul style="margin:0;">' + known.map(function (domain) {
						var line = '<li><code>' + escapeHtml(domain) + '</code>';
						if (registered.indexOf(domain) !== -1) {
							line += ' <span style="color:#00a32a;">&mdash; just registered</span>';
						} else if (domain === dom.current) {
							line += ' <span style="color:#646970;">&mdash; you are here</span>';
						}
						return line + '</li>';
					}).join('') + '</ul>';

					html += '<p class="description">Visitors can record consent on these addresses.';
					if (dom.checked_ago) {
						html += ' ' + escapeHtml(dom.checked_ago) + '.';
					}
					html += '</p>';
				} else {
					html += '<em>No domains registered yet.</em>';
				}

				if (dom.error) {
					html += '<p class="description" style="color:#b32d2e;">' + escapeHtml(dom.error) + '</p>';
				} else if (dom.current && !dom.current_registered) {
					html += '<p class="description" style="color:#b32d2e;"><strong>You are viewing this page on ' +
						'<code>' + escapeHtml(dom.current) + '</code>, which is not registered.</strong><br>' +
						(dom.can_register
							? 'Consent cannot be recorded there yet. Click "Sync Now" to register it.'
							: 'Consent cannot be recorded there. This address is not a public domain, so it cannot be registered.') +
						'</p>';
				}

				$domains.html(html);

				// Compliance Framework.
				var framework = d.compliance_framework || '';
				var frameworkLabels = config.frameworks || {};
				$('#consently-remote-framework').text(
					framework
						? frameworkLabels[framework] || framework.toUpperCase()
						: 'Not set'
				);

				// Privacy Laws and Geo-Targeting, named by the server.
				var names = d.names || {};
				var strings = config.strings || {};
				var $laws = $('#consently-remote-laws');
				if (!Array.isArray(names.laws)) {
					$laws.empty().append($('<em>').text(strings.notAvailable));
				} else if (names.laws.length === 0) {
					$laws.empty().append($('<em>').text(strings.noLaws));
				} else {
					$laws.text(names.laws.join(', '));
				}

				var geo = Array.isArray(names.geo) ? names.geo : [];
				if (geo.length > 0) {
					$('#consently-remote-regions').text(geo.join(', '));
				} else {
					$('#consently-remote-regions').empty().append($('<em>').text(strings.allVisitors));
				}

				// Blocking Rules.
				var rules = d.blocking_rules || d.blockingRules || {};
				var scriptCount = (rules.scripts || []).length;
				var embedCount = (rules.embeds || []).length;
				var iframeCount = (rules.iframes || []).length;
				var totalRules = scriptCount + embedCount + iframeCount;
				if (totalRules > 0) {
					$('#consently-remote-blocking-rules').text(
						totalRules + ' rule(s): ' + scriptCount + ' scripts, ' + embedCount + ' embeds, ' + iframeCount + ' iframes'
					);
				} else {
					$('#consently-remote-blocking-rules').html('<em>No blocking rules configured</em>');
				}

				$status
					.addClass('notice-success')
					.text(config.strings && config.strings.synced ? config.strings.synced : 'Configuration synced!')
					.show();
			} else {
				var message = response.data && response.data.message
					? response.data.message
					: config.strings.syncFailed;
				$status
					.addClass('notice-error')
					.text(message)
					.show();
			}

			// Auto-hide status after 5 seconds.
			setTimeout(function () {
				$status.fadeOut(300, function () {
					$(this).empty().removeClass('notice-success notice-error').show();
				});
			}, 5000);
		});
	});

	/* ======================================================================
	   Cookie Scanner
	   ====================================================================== */

	var pollCount = 0;
	var maxPolls = 24; // ~120 seconds max polling.

	// Trigger scan.
	$(document).on('click', '#consently-run-scan', function () {
		var $btn = $(this);
		var $progress = $('#consently-scan-progress');
		var $results = $('#consently-scan-results');
		var $progressFill = $('#consently-progress-bar');
		var $progressText = $('#consently-scan-status-text');

		// Reset UI.
		$results.hide();
		$progress.show();
		$progressFill.css({ width: '0%', background: '#2271b1' }).addClass('striped');
		$progressText.text(config.strings && config.strings.scanning ? config.strings.scanning : 'Running local analysis...');
		pollCount = 0;

		$btn.prop('disabled', true);
		$btn.data('original-text', $btn.text());
		$btn.text(config.strings && config.strings.scanning ? config.strings.scanning : 'Scanning...');

		ajaxPost('consently_trigger_scan', {}, function (response) {
			if (response.success && response.data && response.data.scan_id) {
				// Local analysis done, remote scan queued.
				$progressFill.css('width', '10%');
				$progressText.text('Local analysis complete. Remote scan queued...');
				pollScanStatus(response.data.scan_id);
			} else {
				var message = response.data && response.data.message
					? response.data.message
					: (config.strings && config.strings.scanFailed ? config.strings.scanFailed : 'Scan failed.');
				$progressFill.css({ width: '100%', background: '#d63638' }).removeClass('striped');
				$progressText.text(message);
				$btn.prop('disabled', false);
				$btn.text($btn.data('original-text'));
			}
		});
	});

	/**
	 * Poll the scan status every 5 seconds.
	 *
	 * Handles all status states: QUEUED, IN_PROGRESS, COMPLETED,
	 * COMPLETED_WITH_WARNINGS, FAILED, CANCELLED.
	 * Calculates progress from subJobTracking when available.
	 *
	 * @param {string} scanId The scan ID.
	 */
	function pollScanStatus(scanId) {
		if (pollTimer) {
			clearInterval(pollTimer);
		}

		pollTimer = setInterval(function () {
			pollCount++;

			if (pollCount >= maxPolls) {
				stopPolling();
				onScanFailed('Scan timed out. Please check back later.');
				return;
			}

			ajaxPost('consently_scan_status', { job_id: scanId }, function (response) {
				if (!response.success) {
					stopPolling();
					onScanFailed(response.data && response.data.message ? response.data.message : 'Status check failed.');
					return;
				}

				var data = response.data || {};
				var status = (data.status || '').toUpperCase();
				var $progressFill = $('#consently-progress-bar');
				var $progressText = $('#consently-scan-status-text');

				// Calculate progress from subJobTracking or estimate from status.
				var progress = 0;
				var subJob = data.subJobTracking || {};
				if (subJob.isChunked && subJob.totalChunks > 0) {
					var done = (subJob.completedChunks || 0) + (subJob.failedChunks || 0);
					progress = Math.round((done / subJob.totalChunks) * 90) + 10; // 10-100%
				} else {
					switch (status) {
						case 'QUEUED':
						case 'PENDING':
							progress = 5;
							break;
						case 'IN_PROGRESS':
							// Increment slightly each poll to show activity.
							var currentWidth = parseFloat($progressFill.css('width')) || 0;
							var parentWidth = $progressFill.parent().width() || 1;
							var currentPct = (currentWidth / parentWidth) * 100;
							progress = Math.min(Math.max(currentPct + 5, 15), 90);
							break;
						case 'COMPLETED':
						case 'COMPLETED_WITH_WARNINGS':
							progress = 100;
							break;
						case 'FAILED':
						case 'CANCELLED':
							progress = 100;
							break;
						default:
							progress = 10;
					}
				}

				$progressFill.css('width', Math.min(progress, 100) + '%');

				switch (status) {
					case 'QUEUED':
					case 'PENDING':
						$progressText.text('Scan queued. Waiting to start...');
						break;
					case 'IN_PROGRESS':
						$progressText.text('Scanning... ' + Math.round(progress) + '%');
						break;
					case 'COMPLETED':
					case 'COMPLETED_WITH_WARNINGS':
						stopPolling();
						$progressFill.css('width', '100%').removeClass('striped');
						var completeMsg = config.strings && config.strings.scanComplete
							? config.strings.scanComplete
							: 'Scan complete!';
						if (status === 'COMPLETED_WITH_WARNINGS') {
							completeMsg += ' (with warnings)';
						}
						$progressText.text(completeMsg);
						fetchScanResults(scanId);
						break;
					case 'FAILED':
						stopPolling();
						onScanFailed('Scan failed on the server.');
						break;
					case 'CANCELLED':
						stopPolling();
						onScanFailed('Scan was cancelled.');
						break;
					default:
						$progressText.text('Scanning...');
				}
			});
		}, 15000);
	}

	/**
	 * Stop the polling interval and reset the scan button.
	 */
	function stopPolling() {
		if (pollTimer) {
			clearInterval(pollTimer);
			pollTimer = null;
		}
		pollCount = 0;
		var $btn = $('#consently-run-scan');
		$btn.prop('disabled', false);
		$btn.text($btn.data('original-text') || 'Run Scan');

		// Clear persisted active scan state.
		ajaxPost('consently_clear_active_scan', {}, function () {});
	}

	/**
	 * Handle scan failure.
	 *
	 * @param {string} message Error message to display.
	 */
	function onScanFailed(message) {
		var $progressFill = $('#consently-progress-bar');
		var $progressText = $('#consently-scan-status-text');

		$progressFill
			.css({ width: '100%', background: '#d63638' })
			.removeClass('striped');
		$progressText.text(message || 'Scan failed.');
	}

	/**
	 * Fetch completed scan results.
	 *
	 * @param {string} scanId The scan ID.
	 */
	function fetchScanResults(scanId) {
		ajaxPost('consently_scan_results', { job_id: scanId }, function (response) {
			if (response.success && response.data) {
				renderScanResults(response.data);
			} else {
				var $results = $('#consently-scan-results');
				var message = response.data && response.data.message
					? response.data.message
					: 'Failed to retrieve scan results.';
				$('#consently-cookie-table tbody').html(
					'<tr><td colspan="6">' + escapeHtml(message) + '</td></tr>'
				);
				$results.show();
			}
		});
	}

	/**
	 * Render scan results into the existing template DOM structure.
	 *
	 * Populates #consently-cookie-table with columns:
	 *   Name | Domain | Category | Source | WP Plugin | Action
	 *
	 * Populates #consently-needs-attention-list and #consently-no-action-list
	 * with classified plugin findings and specific recommended actions.
	 *
	 * @param {Object} data Scan results from server.
	 *   - data.cookies: Array of merged cookie objects.
	 *   - data.findings: { needs_attention: [], no_action: [] }
	 *   - data.scan_metadata: { status, scan_duration, total_cookies, warnings }
	 */
	function renderScanResults(data) {
		var $results = $('#consently-scan-results');

		// --- Banner Position ---
		var pos = data.consently_position || {};
		if (pos.found) {
			var posHtml = '';
			if (pos.loaded_first) {
				posHtml = '<p class="status-good"><span class="dashicons dashicons-yes-alt"></span> ' +
					'Consently banner loads before all other scripts (position ' + pos.position + ').</p>';
			} else {
				posHtml = '<p class="status-warning"><span class="dashicons dashicons-warning"></span> ' +
					'Consently banner is at position ' + pos.position + '. There are scripts loading before it.</p>';
			}
			$('#consently-banner-position-content').html(posHtml);
			$('#consently-banner-position').show();
		}

		// --- Scan Summary ---
		var meta = data.scan_metadata || {};
		var cookies = data.cookies || [];
		var storage = data.storage || [];
		var scripts = data.third_party_scripts || [];
		var pixels = data.tracking_pixels || [];
		var tagManagers = data.tag_managers || [];
		var iframes = data.iframes || [];
		var trackers = data.trackers || [];

		var summaryHtml = '<table class="widefat">';
		summaryHtml += '<tr><td><strong>Status</strong></td><td>' + escapeHtml(meta.status || '') + '</td></tr>';
		if (meta.scan_duration) {
			summaryHtml += '<tr><td><strong>Duration</strong></td><td>' + (meta.scan_duration / 1000).toFixed(1) + 's</td></tr>';
		}
		summaryHtml += '<tr><td><strong>Cookies</strong></td><td>' + cookies.length + '</td></tr>';
		summaryHtml += '<tr><td><strong>Storage Items</strong></td><td>' + storage.length + '</td></tr>';
		summaryHtml += '<tr><td><strong>Third-Party Scripts</strong></td><td>' + scripts.length + '</td></tr>';
		summaryHtml += '<tr><td><strong>Tracking Pixels</strong></td><td>' + pixels.length + '</td></tr>';
		summaryHtml += '<tr><td><strong>Tag Managers</strong></td><td>' + tagManagers.length + '</td></tr>';
		summaryHtml += '<tr><td><strong>Iframes</strong></td><td>' + iframes.length + '</td></tr>';
		summaryHtml += '<tr><td><strong>Trackers</strong></td><td>' + trackers.length + '</td></tr>';
		summaryHtml += '</table>';
		$('#consently-scan-summary-content').html(summaryHtml);
		$('#consently-scan-summary').show();

		// --- Cookies ---
		var $cookieTbody = $('#consently-cookie-table tbody');
		$cookieTbody.empty();
		$('#consently-cookie-count').text(cookies.length);

		// Build a lookup of existing cookies (name -> {name, category}) for comparison.
		var existingSet = data.existing_cookies || {};

		if (cookies.length > 0) {
			for (var i = 0; i < cookies.length; i++) {
				var cookie = cookies[i];
				var newBadge = cookie.is_new ? ' <span class="consently-new-badge">NEW</span>' : '';
				var wpPlugin = (cookie.wp_context && cookie.wp_context.plugin_slug) ? escapeHtml(cookie.wp_context.plugin_slug) : '';
				var source = escapeHtml(cookie.source || 'remote');

				// Action column: "Added" if already in manager, "Add" button otherwise.
				// Use the managed cookie's category if available (may have been updated in dashboard).
				var cookieNameLower = (cookie.name || '').toLowerCase();
				var displayCategory = cookie.category || 'unclassified';
				var status = '';
				if (existingSet[cookieNameLower]) {
					displayCategory = existingSet[cookieNameLower].category || displayCategory;
					status = '<span class="cookie-status cookie-status--added">Added</span>';
				} else {
					status = '<button type="button" class="button button-small consently-add-cookie-btn" ' +
					'data-cookie-name="' + escapeHtml(cookie.name || '') + '" ' +
					'data-cookie-domain="' + escapeHtml(cookie.domain || '') + '" ' +
					'data-cookie-category="' + escapeHtml(cookie.category || 'UNCLASSIFIED') + '" ' +
					'data-cookie-vendor="' + escapeHtml(cookie.vendor || '') + '" ' +
					'data-cookie-expiration="' + escapeHtml(cookie.expiration || '') + '" ' +
					'data-cookie-storage-type="' + escapeHtml(cookie.storageType || 'cookie') + '" ' +
					'data-cookie-description="' + escapeHtml(cookie.description || '') + '" ' +
					'data-cookie-is-third-party="' + (cookie.isThirdParty ? '1' : '0') + '"' +
					'>Add</button>';
				}

				var catClass = displayCategory ? 'cookie-category--' + escapeHtml(displayCategory.toLowerCase()) : '';

				$cookieTbody.append(
					'<tr>' +
					'<td><strong>' + escapeHtml(cookie.name || '') + '</strong>' + newBadge + '</td>' +
					'<td>' + escapeHtml(cookie.domain || '') + '</td>' +
					'<td><span class="cookie-category ' + catClass + '">' + escapeHtml(displayCategory) + '</span></td>' +
					'<td>' + source + '</td>' +
					'<td>' + wpPlugin + '</td>' +
					'<td>' + status + '</td>' +
					'</tr>'
				);
			}
		} else {
			$cookieTbody.append('<tr><td colspan="6">No cookies were detected.</td></tr>');
		}

		// --- Storage ---
		renderSimpleTable(storage, '#consently-storage-section', '#consently-storage-table tbody', '#consently-storage-count', function (item) {
			var keyLower = (item.key || '').toLowerCase();
			var displayCategory = item.category || '';
			var statusCol = '';
			if (existingSet[keyLower]) {
				displayCategory = existingSet[keyLower].category || displayCategory;
				statusCol = '<span class="cookie-status cookie-status--added">Added</span>';
			} else {
				statusCol = '<button type="button" class="button button-small consently-add-cookie-btn" ' +
					'data-cookie-name="' + escapeHtml(item.key || '') + '" ' +
					'data-cookie-domain="' + escapeHtml(item.origin || '') + '" ' +
					'data-cookie-category="' + escapeHtml(item.category || 'UNCLASSIFIED') + '" ' +
					'data-cookie-vendor="' + escapeHtml(item.vendor || '') + '" ' +
					'data-cookie-storage-type="' + escapeHtml(item.type || '') + '" ' +
					'>Add</button>';
			}
			var catClass = displayCategory ? 'cookie-category--' + escapeHtml(displayCategory.toLowerCase()) : '';
			return '<tr>' +
				'<td><span class="cookie-category">' + escapeHtml(item.type || '') + '</span></td>' +
				'<td><code>' + escapeHtml(item.key || '') + '</code></td>' +
				'<td>' + escapeHtml(item.origin || '') + '</td>' +
				'<td><span class="cookie-category ' + catClass + '">' + escapeHtml(displayCategory) + '</span></td>' +
				'<td>' + escapeHtml(item.vendor || '') + '</td>' +
				'<td>' + statusCol + '</td>' +
				'</tr>';
		});

		// --- Third-Party Scripts ---
		renderSimpleTable(scripts, '#consently-scripts-section', '#consently-scripts-table tbody', '#consently-scripts-count', function (item) {
			var url = escapeHtml(item.url || '');
			var shortUrl = url.length > 80 ? url.substring(0, 80) + '...' : url;
			return '<tr>' +
				'<td>' + escapeHtml(item.domain || '') + '</td>' +
				'<td title="' + url + '">' + shortUrl + '</td>' +
				'<td>' + escapeHtml(item.category || '') + '</td>' +
				'<td>' + escapeHtml(item.vendor || '') + '</td>' +
				'</tr>';
		});

		// --- Tracking Pixels ---
		renderSimpleTable(pixels, '#consently-pixels-section', '#consently-pixels-table tbody', '#consently-pixels-count', function (item) {
			return '<tr>' +
				'<td>' + escapeHtml(item.domain || '') + '</td>' +
				'<td>' + escapeHtml(item.type || '') + '</td>' +
				'<td>' + escapeHtml(item.category || '') + '</td>' +
				'<td>' + escapeHtml(item.vendor || '') + '</td>' +
				'</tr>';
		});

		// --- Tag Managers ---
		if (tagManagers.length > 0) {
			var $tmTbody = $('#consently-tagmanagers-table tbody');
			$tmTbody.empty();
			for (var t = 0; t < tagManagers.length; t++) {
				var tm = tagManagers[t];
				$tmTbody.append(
					'<tr>' +
					'<td><strong>' + escapeHtml(tm.name || '') + '</strong></td>' +
					'<td><code>' + escapeHtml(tm.containerId || '') + '</code></td>' +
					'<td>' + escapeHtml(tm.url || '') + '</td>' +
					'</tr>'
				);
			}
			$('#consently-tagmanagers-section').show();
		}

		// --- Iframes ---
		renderSimpleTable(iframes, '#consently-iframes-section', '#consently-iframes-table tbody', '#consently-iframes-count', function (item) {
			return '<tr>' +
				'<td>' + escapeHtml(item.src || item.url || '') + '</td>' +
				'<td>' + escapeHtml(item.origin || '') + '</td>' +
				'<td>' + escapeHtml(item.category || '') + '</td>' +
				'<td>' + escapeHtml(item.vendor || '') + '</td>' +
				'</tr>';
		});

		// --- Trackers ---
		renderSimpleTable(trackers, '#consently-trackers-section', '#consently-trackers-table tbody', '#consently-trackers-count', function (item) {
			return '<tr>' +
				'<td>' + escapeHtml(item.domain || '') + '</td>' +
				'<td>' + escapeHtml(item.type || '') + '</td>' +
				'<td>' + escapeHtml(item.category || '') + '</td>' +
				'<td>' + escapeHtml(item.vendor || '') + '</td>' +
				'</tr>';
		});

		// --- Plugin Findings ---
		var findings = data.findings || {};
		var needsAttention = findings.needs_attention || [];
		var noAction = findings.no_action || [];
		var $needsAttention = $('#consently-needs-attention-list').empty();
		var $noAction = $('#consently-no-action-list').empty();

		renderFindingsList(needsAttention, $needsAttention, '#consently-needs-attention');
		renderFindingsList(noAction, $noAction, '#consently-no-action');

		if (needsAttention.length > 0 || noAction.length > 0) {
			$('#consently-plugin-findings').show();
		}

		// --- Warnings ---
		var warnings = (meta.warnings || []);
		var skippedUrls = (meta.skipped_urls || []);
		if (warnings.length > 0 || skippedUrls.length > 0) {
			var $warnList = $('#consently-warnings-list').empty();
			for (var w = 0; w < warnings.length; w++) {
				$warnList.append('<li>' + escapeHtml(warnings[w].message || warnings[w]) + '</li>');
			}
			for (var s = 0; s < skippedUrls.length; s++) {
				var skip = skippedUrls[s];
				$warnList.append('<li>Skipped: ' + escapeHtml(skip.url || '') + ' — ' + escapeHtml(skip.reason || '') + '</li>');
			}
			$('#consently-warnings-section').show();
		}

		$results.show();
	}

	/**
	 * Render a simple table section — show section if items exist, populate tbody.
	 */
	function renderSimpleTable(items, sectionSelector, tbodySelector, countSelector, rowFn) {
		if (!items || items.length === 0) return;
		var $tbody = $(tbodySelector).empty();
		if (countSelector) $(countSelector).text(items.length);
		for (var i = 0; i < items.length; i++) {
			$tbody.append(rowFn(items[i]));
		}
		$(sectionSelector).show();
	}

	/**
	 * Render a plugin findings list.
	 */
	function renderFindingsList(items, $list, wrapperSelector) {
		if (items.length === 0) {
			$(wrapperSelector).hide();
			return;
		}
		for (var i = 0; i < items.length; i++) {
			var f = items[i];
			var cssClass = $(wrapperSelector).attr('id').indexOf('attention') !== -1
				? 'notice notice-warning inline'
				: 'notice notice-success inline';
			var li = '<li class="' + cssClass + '" style="margin: 4px 0; padding: 8px 12px;">';
			li += '<strong>' + escapeHtml(f.name || '') + '</strong>';
			if (f.category) {
				li += ' <span class="cookie-category cookie-category--' + escapeHtml(f.category.toLowerCase()) + '">' + escapeHtml(f.category) + '</span>';
			}
			li += '<br>' + escapeHtml(f.details || '');
			if (f.plugin_slug) {
				li += ' <em>(' + escapeHtml(f.plugin_slug) + ')</em>';
			}
			if (f.recommended_action) {
				li += '<br><em class="description">' + escapeHtml(f.recommended_action) + '</em>';
			}
			li += '</li>';
			$list.append(li);
		}
		$(wrapperSelector).show();
	}

	/* ======================================================================
	   Scan History - View Past Results
	   ====================================================================== */

	$(document).on('click', '.consently-view-scan', function (e) {
		e.preventDefault();

		var $link = $(this);
		var scanId = $link.data('scan-id');

		if (!scanId) return;

		// Show loading state.
		$link.text(config.strings.loading || 'Loading...');

		// Reset previous results.
		resetScanResults();

		ajaxPost('consently_scan_results', { job_id: scanId }, function (response) {
			$link.text(config.strings.viewResults || 'View Results');

			if (response.success) {
				renderScanResults(response.data);

				// Scroll to results.
				$('html, body').animate({
					scrollTop: $('#consently-scan-results').offset().top - 50
				}, 300);
			} else {
				var msg = (response.data && response.data.message) ? response.data.message : 'Failed to load scan results.';
				alert(msg);
			}
		});
	});

	/**
	 * Reset all scan result sections to their initial hidden/empty state.
	 */
	function resetScanResults() {
		$('#consently-scan-results').hide();
		$('#consently-banner-position').hide();
		$('#consently-banner-position-content').empty();
		$('#consently-scan-summary').hide();
		$('#consently-scan-summary-content').empty();
		$('#consently-cookie-table tbody').empty();
		$('#consently-cookie-count').empty();
		$('#consently-storage-section').hide();
		$('#consently-storage-table tbody').empty();
		$('#consently-scripts-section').hide();
		$('#consently-scripts-table tbody').empty();
		$('#consently-pixels-section').hide();
		$('#consently-pixels-table tbody').empty();
		$('#consently-tagmanagers-section').hide();
		$('#consently-tagmanagers-table tbody').empty();
		$('#consently-iframes-section').hide();
		$('#consently-iframes-table tbody').empty();
		$('#consently-trackers-section').hide();
		$('#consently-trackers-table tbody').empty();
		$('#consently-plugin-findings').hide();
		$('#consently-needs-attention-list').empty();
		$('#consently-no-action-list').empty();
		$('#consently-warnings-section').hide();
		$('#consently-warnings-list').empty();
	}

	/* ======================================================================
	   Add Cookie to Cookie Manager
	   ====================================================================== */

	$(document).on('click', '.consently-add-cookie-btn', function () {
		var $btn = $(this);
		var originalText = $btn.text();

		$btn.prop('disabled', true).text('Adding...');

		ajaxPost('consently_add_cookie', {
			name: $btn.data('cookie-name'),
			domain: $btn.data('cookie-domain'),
			category: $btn.data('cookie-category'),
			vendor: $btn.data('cookie-vendor'),
			expiration: $btn.data('cookie-expiration'),
			storageType: $btn.data('cookie-storage-type'),
			description: $btn.data('cookie-description'),
			isThirdParty: $btn.data('cookie-is-third-party')
		}, function (response) {
			if (response.success) {
				$btn.replaceWith('<span class="cookie-status cookie-status--added">Added</span>');
			} else {
				var msg = (response.data && response.data.message) ? response.data.message : 'Failed to add.';
				if (msg.toLowerCase().indexOf('unique') !== -1 || msg.toLowerCase().indexOf('already') !== -1) {
					$btn.replaceWith('<span class="cookie-status cookie-status--categorized">Already exists</span>');
				} else {
					$btn.prop('disabled', false).text(originalText);
					alert(msg);
				}
			}
		});
	});

	/* ======================================================================
	   Resume Active Scan on Page Load
	   ====================================================================== */

	if (config.activeScan && config.activeScan.scan_id) {
		// Show the scanner tab and progress UI.
		$('.nav-tab[data-tab="scanner"]').trigger('click');
		$('#consently-scan-progress').show();
		$('#consently-scan-status-text').text(config.strings && config.strings.scanning ? config.strings.scanning : 'Scan in progress...');
		$('#consently-progress-bar').css({ width: '30%', background: '#2271b1' }).addClass('striped');
		$('#consently-run-scan').prop('disabled', true).text(config.strings && config.strings.scanning ? config.strings.scanning : 'Scanning...');

		pollScanStatus(config.activeScan.scan_id);
	}

	/* ======================================================================
	   Diagnostics - Copy to Clipboard
	   ====================================================================== */

	$(document).on('click', '#consently-copy-diagnostics', function () {
		var $btn = $(this);
		var $table = $('#consently-diagnostics-table');
		var textContent = '';

		// Build plain text from table rows.
		$table.find('tr').each(function () {
			var $cells = $(this).find('th, td');
			var rowParts = [];
			$cells.each(function () {
				rowParts.push($(this).text().trim());
			});
			textContent += rowParts.join(': ') + '\n';
		});

		textContent = textContent.trim();

		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(textContent).then(function () {
				showCopyFeedback($btn);
			}).catch(function () {
				fallbackCopy(textContent);
				showCopyFeedback($btn);
			});
		} else {
			fallbackCopy(textContent);
			showCopyFeedback($btn);
		}
	});

	/**
	 * Fallback copy using a temporary textarea.
	 *
	 * @param {string} text Text to copy.
	 */
	function fallbackCopy(text) {
		var textarea = document.createElement('textarea');
		textarea.value = text;
		textarea.style.position = 'fixed';
		textarea.style.left = '-9999px';
		document.body.appendChild(textarea);
		textarea.select();
		try {
			document.execCommand('copy');
		} catch (e) {
			// Silently fail.
		}
		document.body.removeChild(textarea);
	}

	/**
	 * Show "Copied!" feedback on the button.
	 *
	 * @param {jQuery} $btn The button element.
	 */
	function showCopyFeedback($btn) {
		var originalText = $btn.text();
		$btn.text('Copied!');
		setTimeout(function () {
			$btn.text(originalText);
		}, 2000);
	}

	/* ======================================================================
	   Notice Dismiss
	   ====================================================================== */

	$(document).on('click', '.consently-notice .notice-dismiss, [data-consently-notice] .notice-dismiss', function () {
		var $notice = $(this).closest('[data-notice-id], [data-consently-notice]');
		var noticeId = $notice.data('notice-id') || $notice.data('consently-notice');

		if (noticeId) {
			ajaxPost('consently_dismiss_notice', { notice_id: noticeId });
		}
	});

	/* ======================================================================
	   Initialization
	   ====================================================================== */

	$(document).ready(function () {
		initTabs();
	});

})(jQuery);
