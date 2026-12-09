function validate(form) {
  form.querySelectorAll('.field-error').forEach(n => n.remove());
  const f = form.elements; let ok = true;
  const fail = (input, msg) => { const s = document.createElement('small'); s.className = 'field-error'; s.textContent = msg; input.after(s); ok = false; };
  if (form.id === 'register-form') {
    if (!/^[A-Za-z0-9_.-]{3,40}$/.test(f.username.value.trim())) fail(f.username, 'Use 3-40 letters, numbers, dot, dash or underscore.');
    if (!/^\S+@\S+\.\S+$/.test(f.email.value.trim())) fail(f.email, 'Enter a valid email address.');
    if (f.password.value.length < 6) fail(f.password, 'Password needs at least 6 characters.');
  } else {
    if (!f.username.value.trim()) fail(f.username, 'Enter your username or email.');
    if (!f.password.value) fail(f.password, 'Enter your password.');
  }
  return ok;
}
// JS helps the user; the server (PHP) still has the final say.
document.querySelectorAll('form[data-validate]').forEach(form =>
  form.addEventListener('submit', e => { if (!validate(form)) e.preventDefault(); }));
