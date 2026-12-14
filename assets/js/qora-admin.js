(() => {
	const copiedMsg = (window.qoraAcAdmin && window.qoraAcAdmin.copiedText) ? window.qoraAcAdmin.copiedText : 'Copied!';
	document.querySelectorAll('.qora-copyable').forEach((el) => {
		el.addEventListener('click', () => {
			const val = el.getAttribute('data-copy') || el.textContent.trim();
			if (navigator.clipboard && navigator.clipboard.writeText) {
				navigator.clipboard.writeText(val).catch(() => {});
			}
			const orig = el.textContent;
			el.textContent = '\u2713 ' + copiedMsg;
			setTimeout(() => {
				el.textContent = orig;
			}, 1200);
		});
	});
})();
