<script>
    (() => {
        const googleLoginLink = document.getElementById('googleLoginPopup');
        if (!googleLoginLink) return;

        let googleLoginPopup = null;

        googleLoginLink.addEventListener('click', (event) => {
            event.preventDefault();

            const popupUrl = new URL(googleLoginLink.href);
            popupUrl.searchParams.set('popup', '1');
            googleLoginPopup = window.open(
                popupUrl.toString(),
                'sagitaGoogleLogin',
                'popup=yes,width=520,height=680,resizable=yes,scrollbars=yes'
            );

            if (!googleLoginPopup) {
                window.location.assign(googleLoginLink.href);
                return;
            }

            googleLoginPopup.focus();
        });

        window.addEventListener('message', (event) => {
            if (event.source !== googleLoginPopup || event.data?.type !== 'sagita-google-login') return;

            if (event.data.success && event.data.redirect) {
                const redirectUrl = new URL(event.data.redirect);
                if (redirectUrl.origin !== event.origin) return;
                window.location.assign(redirectUrl.href);
                return;
            }

            alert(event.data.message || 'Login Google gagal. Silakan coba lagi.');
        });
    })();
</script>
