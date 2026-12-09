<?php if ($app ?? false): ?>
</main></div><?php endif ?>
<footer>
    <div class="fgrid">
<div>
    <b class="fb">Bloom</b>
<p>A gentle, private place to understand your cycle, your symptoms and your body.</p>
</div>
<div>
    <b>Explore</b><a href="/">Home</a><a href="/about">About</a>
    <a href="/features">Features</a></div>
<div><b>Your account</b><?php if (me()): ?><a href="/dashboard">Dashboard</a><a href="/logout">Logout</a><?php else: ?><a href="/login">Login</a><a href="/register">Create account</a><?php endif ?></div>
</div><small>&copy; <?= date('Y') ?> Bloom · Online Women's Health Tracker. For information only, not a substitute for medical advice.</small></footer>
</body></html>
