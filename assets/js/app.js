function toggleNav() {
  const nav = document.getElementById('navLinks');
  if (nav) nav.classList.toggle('open');
}

document.addEventListener('submit', async (e) => {
  const form = e.target.closest('form[data-ajax-cart]');
  if (!form) return;

  e.preventDefault();
  const data = new FormData(form);
  data.append('ajax', '1');

  try {
    const res = await fetch(form.action, { method: 'POST', body: data });
    if (res.redirected) {
      window.location.href = res.url;
      return;
    }
    const json = await res.json();
    if (json.ok) {
      const counter = document.getElementById('cartCount');
      if (counter) counter.textContent = json.cart_count;
      alert('Added to cart!');
    } else if (json.error) {
      alert(json.error);
    }
  } catch {
    form.submit();
  }
});
