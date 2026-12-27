const navSlide = () => {
	const burgermenu = document.querySelector('.burgermenu');
	const nav = document.querySelector('.nav-links');

	burgermenu.addEventListener('click', () => {
		nav.classList.toggle('nav-active');
		burgermenu.classList.toggle('toggle');
		burgermenu.setAttribute('aria-expanded', nav.classList.contains('nav-active'));
	});
}

navSlide();
