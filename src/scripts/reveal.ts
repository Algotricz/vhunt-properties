const els = document.querySelectorAll<HTMLElement>('[data-reveal]');
if (!('IntersectionObserver' in window)) {
  els.forEach((el) => el.classList.add('is-in'));
} else {
  const io = new IntersectionObserver(
    (entries) => entries.forEach((en) => {
      if (en.isIntersecting) { (en.target as HTMLElement).classList.add('is-in'); io.unobserve(en.target); }
    }),
    { rootMargin: '0px 0px -8% 0px', threshold: 0.08 },
  );
  els.forEach((el, i) => { el.style.transitionDelay = `${(Number(el.dataset.reveal) || 0) * 80}ms`; io.observe(el); });
}
