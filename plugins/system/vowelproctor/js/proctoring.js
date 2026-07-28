/**
 * Vowel LMS — Quiz Proctoring
 * Injected into com_tmt quiz view by plg_system_vowelproctor.
 * Requires window.VowelProctorConfig to be set by the PHP plugin.
 */
(function () {
	'use strict';

	var cfg = window.VowelProctorConfig;

	if (!cfg || !cfg.attemptId || !cfg.proctoringEnabled) {
		return;
	}

	// ─── State ──────────────────────────────────────────────────────────────────

	var STORAGE_KEY   = 'vproctor_v_' + cfg.attemptId;
	var violations    = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || '{"low":0,"medium":0,"high":0}');
	var quizSubmitted = false;
	var webcamVideo   = null;
	var webcamCanvas  = null;

	// Screen recording state
	var screenRecorder   = null;
	var screenChunkIndex = 0;
	var pendingUploads   = 0;
	var mergeFired       = false;

	// ─── Mobile WebView detection ────────────────────────────────────────────────

	function isMobileWebView() {
		// Flag injected by React Native WebView via injectedJavaScript prop
		if (window.IS_MOBILE_WEBVIEW === true) { return true; }
		if (window.PROCTOR_PLATFORM === 'mobile') { return true; }
		// ReactNativeWebView bridge object is present in all RN WebViews
		if (window.ReactNativeWebView !== undefined) { return true; }

		var ua = navigator.userAgent || '';
		var isMobile  = /Android|iPhone|iPad|iPod/i.test(ua);
		// "wv" appears in Android WebView UA strings; iOS WKWebView lacks "Safari/"
		var isWebView = /\bwv\b/i.test(ua)
			|| (isMobile && /iPhone|iPad/.test(ua) && !/Safari\//.test(ua));

		return isMobile || isWebView;
	}

	// ─── Screenshot block overlay ───────────────────────────────────────────────

	function blockScreenshot(description) {
		// Flash a full-screen opaque shield immediately on keydown.
		// Because the browser renders synchronously before the OS screenshot is taken
		// in most cases, the shield — not the quiz — appears in the captured image.
		// Keep it visible past keyup (500 ms) to cover both press and release timing.
		var shield = document.createElement('div');
		shield.style.cssText =
			'position:fixed;top:0;left:0;width:100vw;height:100vh;' +
			'background:#111;z-index:2147483647;display:flex;' +
			'align-items:center;justify-content:center;' +
			'flex-direction:column;gap:12px;color:#fff;text-align:center;padding:20px;';
		shield.innerHTML =
			'<div style="font-size:2em;">🚫</div>' +
			'<div style="font-size:1.2em;font-weight:bold;">Screenshots are not permitted</div>' +
			'<div style="font-size:0.9em;color:#aaa;">This attempt has been recorded.</div>';
		document.body.appendChild(shield);

		logEvent('screenshot_attempt', 2, description || 'Screenshot shortcut blocked');
		showToast('Screenshots are not allowed during this quiz. This has been recorded.', 'error');

		setTimeout(function () { shield.remove(); }, 500);
	}

	// ─── Toast ──────────────────────────────────────────────────────────────────

	function showToast(msg, type) {
		var t = document.createElement('div');
		t.className = 'vproctor-toast vproctor-toast--' + (type || 'warning');
		t.textContent = msg;
		document.body.appendChild(t);
		setTimeout(function () { t.remove(); }, 6000);
	}

	// ─── Log event to server ────────────────────────────────────────────────────

	function logEvent(eventType, severity, description, snapshot) {
		var fd = new FormData();
		fd.append('option',      'com_ajax');
		fd.append('plugin',      'vowelproctor');
		fd.append('group',       'system');
		fd.append('format',      'json');
		fd.append('attempt_id',  cfg.attemptId);
		fd.append('quiz_id',     cfg.testId);
		fd.append('event_type',  eventType);
		fd.append('severity',    severity);
		fd.append('description', description || '');
		fd.append(cfg.tokenName, '1');

		if (snapshot) {
			fd.append('snapshot', snapshot);
		}

		fetch(cfg.baseUrl + 'index.php', { method: 'POST', body: fd })
			.then(function (res) { return res.json(); })
			.then(function (data) {
				if (data && data.data && data.data.violations) {
					violations = data.data.violations;
					sessionStorage.setItem(STORAGE_KEY, JSON.stringify(violations));
					checkThreshold();
				}
			})
			.catch(function () {});

		if (severity >= 3)      { violations.high++;   }
		else if (severity >= 2) { violations.medium++; }
		else                    { violations.low++;     }

		sessionStorage.setItem(STORAGE_KEY, JSON.stringify(violations));
		checkThreshold();
	}

	// ─── Violation threshold → auto-submit ──────────────────────────────────────

	function checkThreshold() {
		if (quizSubmitted) { return; }

		var overHigh   = violations.high   >= cfg.highThreshold;
		var overMedium = violations.medium >= cfg.mediumThreshold;

		if (overHigh || overMedium) {
			quizSubmitted = true;
			showToast('Quiz is being auto-submitted: proctoring violation limit reached.', 'error');

			setTimeout(function () {
				if (window.TestObj && typeof window.TestObj.submitTest === 'function') {
					window.TestObj.submitTest(1, function () {});
				} else {
					var btn = document.querySelector('[data-js-id="submittest"]');
					if (btn) { btn.click(); }
					else {
						var form = document.getElementById('adminForm');
						if (form) { form.submit(); }
					}
				}
			}, 2500);
		}
	}

	// ─── Block quiz UI ──────────────────────────────────────────────────────────

	function blockQuiz(msg) {
		var overlay = document.createElement('div');
		overlay.className = 'vproctor-block-overlay';
		overlay.innerHTML =
			'<div class="vproctor-block-msg">' +
				'<h3>Access Denied</h3>' +
				'<p>' + msg + '</p>' +
				'<button onclick="location.reload()" class="btn btn-primary mt-10">Reload &amp; Try Again</button>' +
			'</div>';
		document.body.appendChild(overlay);
	}

	// ─── 1. Webcam — stream setup (called after stream is acquired) ──────────────

	function setupWebcamStream(stream) {
		// Use the VISIBLE preview element for canvas capture too.
		// A visible, playing <video> always has decoded frames;
		// hidden / off-screen elements may skip decoding and produce black captures.
		webcamVideo             = document.createElement('video');
		webcamVideo.id          = 'vproctor-preview';
		webcamVideo.className   = 'vproctor-webcam-preview';
		webcamVideo.srcObject   = stream;
		webcamVideo.autoplay    = true;
		webcamVideo.muted       = true;
		webcamVideo.playsInline = true;
		document.body.appendChild(webcamVideo);

		webcamCanvas        = document.createElement('canvas');
		webcamCanvas.width  = 320;
		webcamCanvas.height = 240;

		logEvent('webcam_started', 1, 'Webcam access granted');

		// Wait for the first frame before starting the interval.
		// readyState-based checks are unreliable for MediaStream sources in some browsers;
		// 'canplay' fires reliably once the video can deliver decoded frames.
		webcamVideo.addEventListener('canplay', function () {
			setInterval(captureSnapshot, cfg.snapshotInterval);
			if (cfg.enableFaceDetect) {
				initFaceDetection();
			}
		}, { once: true });

		// Fallback: if canplay already fired (stream was ready immediately), start now
		if (webcamVideo.readyState >= 3) {
			setInterval(captureSnapshot, cfg.snapshotInterval);
			if (cfg.enableFaceDetect) {
				initFaceDetection();
			}
		}
	}

	// Request webcam standalone — used when screen recording is OFF
	function initWebcam() {
		if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
			logEvent('webcam_unavailable', 1, 'Browser does not support getUserMedia');
			return;
		}

		navigator.mediaDevices.getUserMedia({ video: true, audio: false })
			.then(function (stream) {
				setupWebcamStream(stream);
			})
			.catch(function (err) {
				var msg = err && err.message ? err.message : String(err);
				logEvent('webcam_denied', 3, 'Webcam access denied: ' + msg);

				if (cfg.requireWebcam) {
					blockQuiz(
						'Webcam access is required to take this proctored quiz. ' +
						'Please allow camera access and reload the page.'
					);
				} else {
					showToast('Webcam access denied. This has been recorded.', 'error');
				}
			});
	}

	// Capture the current webcam frame and return a base64 JPEG string, or null if not ready.
	// Used by both periodic snapshots and face-detection events.
	function captureFrame() {
		if (!webcamVideo || !webcamCanvas || !webcamVideo.videoWidth) { return null; }
		var ctx = webcamCanvas.getContext('2d');
		ctx.drawImage(webcamVideo, 0, 0, 320, 240);
		return webcamCanvas.toDataURL('image/jpeg', 0.65);
	}

	function captureSnapshot() {
		var base64 = captureFrame();
		if (!base64) { return; }
		logEvent('snapshot', 1, 'Periodic webcam snapshot', base64);
	}

	// ─── 2. Tab switch / focus detection ────────────────────────────────────────

	function initTabDetection() {
		document.addEventListener('visibilitychange', function () {
			if (document.hidden) {
				logEvent('tab_switch', 2, 'User navigated away from quiz tab');
			} else {
				showToast(
					'Warning: We detected you left the quiz tab. This has been recorded.',
					'warning'
				);
			}
		});

		window.addEventListener('blur', function () {
			if (!document.hidden) {
				logEvent('window_blur', 1, 'Quiz window lost focus');
			}
		});
	}

	// ─── 3. Fullscreen enforcement ───────────────────────────────────────────────

	function initFullscreen() {
		if (!cfg.enforceFullscreen) { return; }

		var el  = document.documentElement;
		var req = el.requestFullscreen
			|| el.webkitRequestFullscreen
			|| el.mozRequestFullScreen
			|| function () {};

		function enterFullscreen() {
			req.call(el).catch(function () {});
		}

		function isFullscreen() {
			return !!(
				document.fullscreenElement ||
				document.webkitFullscreenElement ||
				document.mozFullScreenElement
			);
		}

		function onFullscreenChange() {
			if (!isFullscreen()) {
				showToast(
					'Warning: You exited fullscreen. Please return to fullscreen. This has been recorded.',
					'warning'
				);
				logEvent('fullscreen_exit', 2, 'User exited fullscreen mode');
				setTimeout(enterFullscreen, 5000);
			}
		}

		setTimeout(enterFullscreen, 800);
		document.addEventListener('fullscreenchange',       onFullscreenChange);
		document.addEventListener('webkitfullscreenchange', onFullscreenChange);
		document.addEventListener('mozfullscreenchange',    onFullscreenChange);
	}

	// ─── 4. Copy-paste restriction ───────────────────────────────────────────────

	function initCopyPaste() {
		document.body.style.userSelect       = 'none';
		document.body.style.webkitUserSelect = 'none';
		document.body.style.MozUserSelect    = 'none';
		document.body.style.msUserSelect     = 'none';

		document.addEventListener('keydown', function (e) {
			var key = e.key ? e.key.toLowerCase() : '';

			if ((e.ctrlKey || e.metaKey) && ['c', 'v', 'x', 'a'].indexOf(key) !== -1) {
				e.preventDefault();
				logEvent('copy_paste_attempt', 1, 'Blocked keyboard shortcut: Ctrl+' + key.toUpperCase());
			}

			// PrintScreen (Windows / Linux)
			if (e.key === 'PrintScreen') {
				e.preventDefault();
				blockScreenshot('PrintScreen key blocked');
			}

			// Mac screenshot shortcuts: ⌘+Shift+3 / 4 / 5
			if (e.metaKey && e.shiftKey && ['3', '4', '5'].indexOf(e.key) !== -1) {
				e.preventDefault();
				blockScreenshot('Mac screenshot shortcut blocked: ⌘+Shift+' + e.key);
			}

			// Windows Snipping Tool: Win+Shift+S (Meta+Shift+S in some browsers)
			if ((e.metaKey || e.ctrlKey) && e.shiftKey && key === 's') {
				e.preventDefault();
				blockScreenshot('Snipping tool shortcut blocked');
			}
		});

		['copy', 'paste', 'cut'].forEach(function (ev) {
			document.addEventListener(ev, function (e) {
				e.preventDefault();
				logEvent('copy_paste_attempt', 1, ev + ' event blocked');
			});
		});

		document.addEventListener('contextmenu', function (e) {
			e.preventDefault();
			logEvent('right_click', 1, 'Right-click context menu blocked');
		});
	}

	// ─── 5a. Screen-share detection (passive, used when recording is OFF) ────────

	function initScreenDetect() {
		if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) { return; }

		var original = navigator.mediaDevices.getDisplayMedia.bind(navigator.mediaDevices);

		navigator.mediaDevices.getDisplayMedia = function (constraints) {
			logEvent('screen_share_attempt', 3, 'User attempted to share their screen');
			showToast('Screen sharing detected and logged. This is a serious violation.', 'error');
			return original(constraints);
		};
	}

	// ─── 5b. Active screen recording ─────────────────────────────────────────────
	//
	// Flow when enableScreenRecording = true:
	//   1. showPermissionsPrompt() — blocking overlay with a single button
	//   2. Button click → requestScreenThenCamera(overlay)
	//   3. getDisplayMedia() called in click handler (satisfies browser gesture)
	//   4. On screen grant → setupMediaRecorder() + then getUserMedia() for webcam
	//   5. On webcam grant → overlay removed, quiz is live
	//
	// Camera (getUserMedia) is NEVER called before screen share is granted,
	// so the browser only shows one permission popup at a time.

	function showPermissionsPrompt() {
		// Safety net: if isMobileWebView() detection in init() missed this device,
		// catch it here before ever blocking the quiz.
		if (isMobileWebView()) {
			logEvent('screen_recording_skipped', 1,
				'Screen recording not available on mobile WebView — webcam proctoring active');
			initWebcam();
			return;
		}

		if (!navigator.mediaDevices || !navigator.mediaDevices.getDisplayMedia) {
			logEvent('screen_recording_unavailable', 1, 'Browser does not support getDisplayMedia');

			if (cfg.requireScreenRecording) {
				blockQuiz(
					'Screen sharing is required for this proctored quiz but your browser does not ' +
					'support it. Please use a recent version of Chrome or Edge.'
				);
			} else {
				// Fall back to webcam-only mode
				initWebcam();
			}
			return;
		}

		var overlay = document.createElement('div');
		overlay.id        = 'vproctor-screen-overlay';
		overlay.className = 'vproctor-block-overlay';
		overlay.innerHTML =
			'<div class="vproctor-block-msg">' +
				'<h3>Screen Recording Required</h3>' +
				'<p>This proctored quiz requires you to share your <strong>entire screen</strong>.<br>' +
				'Click the button below. In the dialog that appears:<br>' +
				'1. Click the <strong>"Entire screen"</strong> tab at the top<br>' +
				'2. Select your screen<br>' +
				'3. Click <strong>Share</strong><br>' +
				'<small style="color:#888">Sharing a window or browser tab is not accepted. ' +
				'Your screen and webcam will be recorded for the duration of this quiz.</small></p>' +
				'<button id="vproctor-share-btn" class="btn btn-primary mt-10">' +
					'Share Entire Screen &amp; Start Quiz' +
				'</button>' +
			'</div>';

		document.body.appendChild(overlay);

		document.getElementById('vproctor-share-btn').addEventListener('click', function () {
			requestScreenThenCamera(overlay);
		});
	}

	function requestScreenThenCamera(overlay) {
		var btn = document.getElementById('vproctor-share-btn');

		if (btn) {
			btn.disabled    = true;
			btn.textContent = 'Waiting for screen permission…';
		}

		// getDisplayMedia must be called directly inside a user-gesture handler.
		// displaySurface:'monitor' pre-selects the "Entire screen" tab in Chrome's picker.
		navigator.mediaDevices.getDisplayMedia({
			video: {
				displaySurface: 'monitor',
				width:     { ideal: 1280, max: 1280 },
				height:    { ideal: 720,  max: 720  },
				frameRate: { ideal: 15,   max: 15   }
			},
			audio: false
		})
		.then(function (screenStream) {
			// Verify the user actually shared their entire screen (not a window or tab).
			// getSettings().displaySurface returns 'monitor'|'window'|'browser'.
			var track    = screenStream.getVideoTracks()[0];
			var surface  = track && track.getSettings ? track.getSettings().displaySurface : null;

			if (surface && surface !== 'monitor') {
				// Wrong surface selected — stop the stream and make them retry.
				track.stop();
				logEvent('screen_share_attempt', 2,
					'User shared ' + surface + ' instead of entire screen');

				if (btn) {
					btn.disabled    = false;
					btn.textContent = 'Share Entire Screen & Start Quiz';
				}
				var p = overlay.querySelector('p');
				if (p) {
					p.innerHTML =
						'<span style="color:#dc3545;font-weight:600">' +
						'You must share your <u>Entire Screen</u>, not a window or tab.' +
						'</span><br>' +
						'Click the button again. In the dialog, click <strong>"Entire screen"</strong> ' +
						'at the top, then click <strong>Share</strong>.' +
						'<br><small style="color:#888">Your screen and webcam will be recorded for ' +
						'the duration of this quiz.</small>';
				}
				return; // abort — user must retry via button
			}

			// Screen share granted and it is the entire screen — start recording
			setupMediaRecorder(screenStream);
			showRecordingBadge();
			logEvent('screen_recording_started', 1, 'Screen recording started');

			// Now ask for webcam as a separate permission
			if (btn) { btn.textContent = 'Requesting camera access…'; }

			if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
				overlay.remove();
				logEvent('webcam_unavailable', 1, 'getUserMedia not supported');
				return;
			}

			navigator.mediaDevices.getUserMedia({ video: true, audio: false })
				.then(function (wcStream) {
					overlay.remove();
					setupWebcamStream(wcStream);
				})
				.catch(function (err) {
					overlay.remove(); // Screen is recording — remove overlay regardless
					var msg = err && err.message ? err.message : String(err);
					logEvent('webcam_denied', 3, 'Webcam access denied: ' + msg);

					if (cfg.requireWebcam) {
						blockQuiz(
							'Webcam access is required for this proctored quiz. ' +
							'Please allow camera access and reload the page.'
						);
					} else {
						showToast('Webcam access denied. This has been recorded.', 'error');
					}
				});
		})
		.catch(function (err) {
			var msg = err && err.message ? err.message : String(err);
			logEvent('screen_recording_denied', 3, 'Screen recording denied: ' + msg);

			if (cfg.requireScreenRecording) {
				// Keep overlay open — let user retry
				if (btn) {
					btn.disabled    = false;
					btn.textContent = 'Share Screen & Start Quiz';
				}
				var p = overlay.querySelector('p');
				if (p) {
					p.innerHTML =
						'<span style="color:#dc3545;font-weight:600">' +
						'Permission denied — you cannot start this quiz without screen sharing.' +
						'</span><br>' +
						'<small style="color:#888">Click the button to try again.</small>';
				}
			} else {
				overlay.remove();
				showToast('Screen recording was declined. This has been logged.', 'error');
				initWebcam(); // Fall back to webcam-only mode
			}
		});
	}

	function setupMediaRecorder(stream) {
		var options = { videoBitsPerSecond: 500000 };

		if (typeof MediaRecorder !== 'undefined' && MediaRecorder.isTypeSupported) {
			if (MediaRecorder.isTypeSupported('video/webm;codecs=vp9')) {
				options.mimeType = 'video/webm;codecs=vp9';
			} else if (MediaRecorder.isTypeSupported('video/webm;codecs=vp8')) {
				options.mimeType = 'video/webm;codecs=vp8';
			} else if (MediaRecorder.isTypeSupported('video/webm')) {
				options.mimeType = 'video/webm';
			}
		}

		screenRecorder   = new MediaRecorder(stream, options);
		screenChunkIndex = 0;

		screenRecorder.ondataavailable = function (e) {
			if (e.data && e.data.size > 0) {
				uploadChunk(e.data, screenChunkIndex++);
			}
		};

		screenRecorder.onerror = function (e) {
			var msg = e.error ? e.error.message : 'unknown';
			logEvent('screen_recording_error', 2, 'MediaRecorder error: ' + msg);
		};

		var chunkMs = (cfg.recordingChunkInterval || 60) * 1000;
		screenRecorder.start(chunkMs);

		// Handle user stopping share from the browser toolbar
		stream.getVideoTracks()[0].addEventListener('ended', function () {
			if (screenRecorder && screenRecorder.state !== 'inactive') {
				screenRecorder.stop();
				screenRecorder = null;
			}

			logEvent('screen_recording_stopped', 3, 'Screen share ended by user');
			showToast('Screen recording stopped. This is a serious violation.', 'error');

			var badge = document.getElementById('vproctor-rec-badge');
			if (badge) { badge.remove(); }
		});
	}

	function uploadChunk(blob, index) {
		pendingUploads++;

		var fd = new FormData();
		fd.append('option',      'com_ajax');
		fd.append('plugin',      'vowelproctor');
		fd.append('group',       'system');
		fd.append('format',      'json');
		fd.append('task',        'uploadChunk');
		fd.append('attempt_id',  cfg.attemptId);
		fd.append('quiz_id',     cfg.testId);
		fd.append('chunk_index', index);
		fd.append('chunk_data',  blob, 'chunk_' + pad3(index) + '.webm');
		fd.append(cfg.tokenName, '1');

		fetch(cfg.baseUrl + 'index.php', { method: 'POST', body: fd })
			.then(function (res) { return res.json(); })
			.then(function ()   { pendingUploads--; })
			.catch(function ()  { pendingUploads--; });
	}

	function triggerMerge(callback) {
		var fd = new FormData();
		fd.append('option',       'com_ajax');
		fd.append('plugin',       'vowelproctor');
		fd.append('group',        'system');
		fd.append('format',       'json');
		fd.append('task',         'mergeRecording');
		fd.append('attempt_id',   cfg.attemptId);
		fd.append('quiz_id',      cfg.testId);
		fd.append('total_chunks', screenChunkIndex);
		fd.append(cfg.tokenName,  '1');

		fetch(cfg.baseUrl + 'index.php', { method: 'POST', body: fd })
			.then(function ()  { if (callback) { callback(); } })
			.catch(function () { if (callback) { callback(); } });
	}

	// Stop recorder + wait for in-flight uploads + merge. Runs at most once.
	function stopAndMerge(then) {
		if (mergeFired) { if (then) { then(); } return; }
		mergeFired = true;

		if (screenRecorder && screenRecorder.state === 'recording') {
			screenRecorder.stop();
			screenRecorder = null;
		}

		if (pendingUploads === 0) {
			triggerMerge(then);
			return;
		}

		var waited = 0;
		var poll = setInterval(function () {
			waited += 200;
			if (pendingUploads === 0 || waited >= 3000) {
				clearInterval(poll);
				triggerMerge(then);
			}
		}, 200);
	}

	// Hook every possible quiz submission path so merge always fires before the form posts.
	function hookQuizSubmit() {
		// Path 1 — TestObj.submitTest (primary com_tmt JavaScript API)
		(function patchTestObj() {
			if (!window.TestObj || typeof window.TestObj.submitTest !== 'function') {
				setTimeout(patchTestObj, 500);
				return;
			}
			var orig = window.TestObj.submitTest.bind(window.TestObj);
			window.TestObj.submitTest = function (t, cb) {
				stopAndMerge(function () { orig(t, cb); });
			};
		}());

		// Path 2 — Submit button click ([data-js-id="submittest"]).
		// Fires in capture phase (before com_tmt's own handlers).
		// After merge completes, re-clicks the button with mergeFired=true so it passes through.
		document.addEventListener('click', function (e) {
			var btn = e.target.closest
				? e.target.closest('[data-js-id="submittest"]')
				: (e.target.getAttribute && e.target.getAttribute('data-js-id') === 'submittest' ? e.target : null);

			if (btn && !mergeFired) {
				e.preventDefault();
				e.stopPropagation();
				stopAndMerge(function () { btn.click(); });
			}
		}, true);

		// Path 3 — form submit fallback (timer expiry, direct form.submit() calls)
		document.addEventListener('submit', function (e) {
			var form = e.target;
			if (form && (form.id === 'adminForm' || form.id === 'tmt-quiz-form') && !mergeFired) {
				e.preventDefault();
				stopAndMerge(function () {
					HTMLFormElement.prototype.submit.call(form);
				});
			}
		}, true);
	}

	function showRecordingBadge() {
		var badge = document.createElement('div');
		badge.id        = 'vproctor-rec-badge';
		badge.className = 'vproctor-rec-badge';
		badge.innerHTML = '<span class="vproctor-rec-dot"></span> REC';
		document.body.appendChild(badge);
	}

	// ─── 6. AI face detection via face-api.js ────────────────────────────────────

	function initFaceDetection() {
		if (!webcamVideo) { return; }

		var script   = document.createElement('script');
		// Commented for loaded from net
		// script.src   = 'https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js';

		// Loaded from local file
		script.src   = cfg.baseUrl + 'plugins/system/vowelproctor/js/face-api.min.js';
		script.async = true;

		script.onload = function () {
			// Commented for loaded from net
			// var MODEL_URL = 'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@0.22.2/weights';

			// Loaded from local file
			var MODEL_URL = cfg.baseUrl + 'plugins/system/vowelproctor/js/weights';

			/* global faceapi */
			faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL)
				.then(function () {
					setInterval(runFaceCheck, cfg.snapshotInterval);
				})
				.catch(function (e) {
					logEvent('face_detection_error', 1, 'Model load failed: ' + (e && e.message ? e.message : e));
				});
		};

		script.onerror = function () {
			logEvent('face_detection_error', 1, 'Failed to load face-api.js from CDN');
		};

		document.head.appendChild(script);
	}

	function runFaceCheck() {
		if (!webcamVideo || !webcamVideo.videoWidth) { return; }
		if (typeof faceapi === 'undefined') { return; } /* global faceapi */

		faceapi.detectAllFaces(
			webcamVideo,
			new faceapi.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.5 })
		)
		.then(function (detections) {
			var count = detections.length;

			if (count === 0) {
				logEvent('face_not_detected', 2, 'No face detected in webcam frame', captureFrame());
				showToast('You are not visible on camera. Please stay in front of your webcam.', 'warning');
			} else if (count > 1) {
				var confidence = detections[0].score || 0;
				logEvent('multiple_faces', 3, count + ' faces detected (confidence: ' + confidence.toFixed(2) + ')', captureFrame());
				showToast('Multiple people detected in your webcam. This has been flagged.', 'error');
			}
		})
		.catch(function (err) {
			var msg = err && err.message ? err.message : String(err);
			logEvent('face_detection_error', 1, 'Face analysis failed: ' + msg);
		});
	}

	// ─── Utility ─────────────────────────────────────────────────────────────────

	function pad3(n) {
		var s = String(n);
		while (s.length < 3) { s = '0' + s; }
		return s;
	}

	// ─── Bootstrap ───────────────────────────────────────────────────────────────

	function init() {
		setTimeout(function () {
			var onMobile = isMobileWebView();

			initTabDetection();
			initCopyPaste();

			// Fullscreen enforcement is not applicable on mobile WebView
			if (!onMobile) {
				initFullscreen();
			}

			if (cfg.enableScreenRecording && !onMobile) {
				// Desktop with screen recording ON:
				// Show a single blocking modal first. The modal's button triggers
				// getDisplayMedia() (screen) then getUserMedia() (webcam) in sequence.
				// Camera is NEVER requested until after screen share is granted.
				hookQuizSubmit();
				showPermissionsPrompt();
			} else {
				// Mobile WebView, or screen recording OFF on desktop:
				// getDisplayMedia is unavailable in mobile WebViews — skip silently
				// and rely on webcam-based proctoring (camera + face detection).
				if (onMobile && cfg.enableScreenRecording) {
					logEvent('screen_recording_skipped', 1,
						'Screen recording not available on mobile WebView — webcam proctoring active');
				}
				initWebcam();
				if (!onMobile) {
					// Only watch for user-initiated screen shares on desktop
					initScreenDetect();
				}
			}
		}, 1200);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

}());
