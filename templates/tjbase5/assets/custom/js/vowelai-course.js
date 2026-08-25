/**
 * Tab switching for the "vowelai" course detail layout (com_tjlms).
 * Scoped to any [data-vowelai-tabgroup] container so the main AI-lesson tab
 * bar and the "Structured Courses" sub-tabs (Overview/Lesson Plan/Discussions)
 * can both use it independently.
 */
(function () {
	'use strict';

	// A tabgroup can be nested inside another tabgroup's panel (e.g. the
	// "Structured Courses" sub-tabs live inside the main AI-tabs panel).
	// querySelectorAll() does not stop at that nested boundary, so every
	// query here is filtered to elements whose *nearest* tabgroup ancestor
	// is this exact group — otherwise a click in the inner group would also
	// run the outer group's handler and wipe out its active panel.
	function belongsToGroup(el, group) {
		return el.closest('[data-vowelai-tabgroup]') === group;
	}

	function activate(group, btn) {
		var target = btn.getAttribute('data-tab-target');

		Array.prototype.forEach.call(group.querySelectorAll('[data-tab-target]'), function (b) {
			if (!belongsToGroup(b, group)) {
				return;
			}

			b.classList.remove('is-active');
			b.setAttribute('aria-selected', 'false');
		});

		btn.classList.add('is-active');
		btn.setAttribute('aria-selected', 'true');

		Array.prototype.forEach.call(group.querySelectorAll('[data-tab-panel]'), function (panel) {
			if (!belongsToGroup(panel, group)) {
				return;
			}

			if (panel.id === target) {
				panel.classList.add('is-active');
			} else {
				panel.classList.remove('is-active');
			}
		});
	}

	document.addEventListener('DOMContentLoaded', function () {
		Array.prototype.forEach.call(document.querySelectorAll('[data-vowelai-tabgroup]'), function (group) {
			Array.prototype.forEach.call(group.querySelectorAll('[data-tab-target]'), function (btn) {
				if (!belongsToGroup(btn, group)) {
					return;
				}

				btn.addEventListener('click', function (e) {
					e.preventDefault();
					activate(group, btn);
				});
			});
		});
	});
})();

/**
 * 2026-08-05: TL;DR "Read more" / "Show less" toggle.
 * Independent IIFE (not part of the tabgroup logic above) since it has nothing to do with
 * tab switching — it just flips an "expanded" class on the clicked button's own
 * .vowelai-tldr__col so the CSS line-clamp on that column's <p> is lifted, and swaps the
 * button label. The buttons previously had no click handler at all (dead
 * `javascript:void(0);` links), so this was a no-op before this change.
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		Array.prototype.forEach.call(document.querySelectorAll('[data-tldr-toggle]'), function (btn) {
			btn.addEventListener('click', function () {
				var col = btn.closest('.vowelai-tldr__col');

				if (!col) {
					return;
				}

				var expanded = col.classList.toggle('is-expanded');
				btn.textContent = expanded ? 'Show less' : 'Read more';
			});
		});
	});
})();

/**
 * 2026-08-05: TL;DR audio play/pause. The template only renders the (hidden, no native
 * controls) <audio> element and un-disables .vowelai-tldr__play when a real TL;DR Audio lesson
 * exists for the course, so this is a no-op - and the button stays disabled, same as before -
 * for any course without one.
 */
(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		Array.prototype.forEach.call(document.querySelectorAll('.vowelai-tldr__play'), function (btn) {
			var wrap  = btn.closest('.vowelai-tldr');
			var audio = wrap ? wrap.querySelector('.vowelai-tldr__audio') : null;

			if (!audio) {
				return;
			}

			var icon = btn.querySelector('i');

			function setIcon(playing) {
				if (!icon) {
					return;
				}

				icon.classList.toggle('fa-play', !playing);
				icon.classList.toggle('fa-pause', playing);
			}

			btn.addEventListener('click', function () {
				if (audio.paused) {
					audio.play();
				} else {
					audio.pause();
				}
			});

			audio.addEventListener('play', function () { setIcon(true); });
			audio.addEventListener('pause', function () { setIcon(false); });
			audio.addEventListener('ended', function () { setIcon(false); });
		});
	});
})();

/**
 * 2026-08-05: AI Podcast audio play/pause + progress bar + time. Same "only wire up if a real
 * <audio> element is present" no-op rule as the TL;DR audio handler above - the custom
 * play/track/time markup is unchanged, this just drives it from the real element instead of the
 * hardcoded 34%/"04:12 / 12:40" placeholder values.
 */
(function () {
	'use strict';

	function formatTime(seconds) {
		if (!isFinite(seconds) || seconds < 0) {
			seconds = 0;
		}

		var mins = Math.floor(seconds / 60);
		var secs = Math.floor(seconds % 60);

		return mins + ':' + (secs < 10 ? '0' : '') + secs;
	}

	document.addEventListener('DOMContentLoaded', function () {
		Array.prototype.forEach.call(document.querySelectorAll('.vowelai-audio__play'), function (btn) {
			var card = btn.closest('.vowelai-card');
			var audio = card ? card.querySelector('.vowelai-audio__el') : null;

			if (!audio) {
				return;
			}

			var icon     = btn.querySelector('i');
			var progress = card.querySelector('.vowelai-audio__progress');
			var time     = card.querySelector('.vowelai-audio__time');

			function setIcon(playing) {
				if (!icon) {
					return;
				}

				icon.classList.toggle('fa-play', !playing);
				icon.classList.toggle('fa-pause', playing);
			}

			function updateTime() {
				if (time) {
					time.textContent = formatTime(audio.currentTime) + ' / ' + formatTime(audio.duration);
				}

				if (progress && audio.duration) {
					progress.style.width = ((audio.currentTime / audio.duration) * 100) + '%';
				}
			}

			btn.addEventListener('click', function () {
				if (audio.paused) {
					audio.play();
				} else {
					audio.pause();
				}
			});

			audio.addEventListener('loadedmetadata', updateTime);
			audio.addEventListener('timeupdate', updateTime);
			audio.addEventListener('play', function () { setIcon(true); });
			audio.addEventListener('pause', function () { setIcon(false); });
			audio.addEventListener('ended', function () { setIcon(false); });
		});
	});
})();
