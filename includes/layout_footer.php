<?php

declare(strict_types=1);

$layoutVariant = isset($layoutVariant) && $layoutVariant === 'public' ? 'public' : 'admin';
?>
        </main>
<?php if ($layoutVariant !== 'public'): ?>
    </div>
<?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script>
(function () {
    'use strict';

    document.querySelectorAll('.toast-alert').forEach(function (toast) {
        var closeBtn = toast.querySelector('.toast-alert-close');
        var dismiss = function () {
            if (toast.parentElement) {
                toast.parentElement.remove();
            }
        };

        if (closeBtn) {
            closeBtn.addEventListener('click', dismiss);
        }

        var autoMs = parseInt(toast.getAttribute('data-auto-dismiss') || '0', 10);
        if (autoMs > 0) {
            window.setTimeout(dismiss, autoMs);
        }
    });

    document.querySelectorAll('form[data-loading-submit]').forEach(function (form) {
        form.addEventListener('submit', function () {
            var submitBtn = form.querySelector('button[type="submit"]');
            if (!submitBtn || submitBtn.disabled) {
                return;
            }
            submitBtn.disabled = true;
            var loadingText = submitBtn.getAttribute('data-loading-text') || 'Memproses...';
            var spinner = document.createElement('span');
            spinner.className = 'spinner-border spinner-border-sm';
            spinner.setAttribute('role', 'status');
            spinner.setAttribute('aria-hidden', 'true');
            var labelSpan = document.createElement('span');
            labelSpan.textContent = loadingText;
            submitBtn.textContent = '';
            submitBtn.appendChild(spinner);
            submitBtn.appendChild(document.createTextNode(' '));
            submitBtn.appendChild(labelSpan);
        });
    });
})();
</script>
</body>
</html>
