    {
        const cover = document.querySelector('a[data-landing-video]');
        if (cover) {
            let observer;

            const play = (manual) => {
                if (!cover.isConnected) return;
                observer?.disconnect();
                document.removeEventListener('visibilitychange', observeVideo);

                const url = new URL(cover.href);
                url.searchParams.set('autoplay', '1');
                url.searchParams.set('playsinline', '1');
                url.searchParams.set('enablejsapi', '1');
                url.searchParams.set('origin', window.location.origin);

                const frame = document.createElement('iframe');
                frame.src = url.href;
                frame.title = 'পণ্যের ভিডিও';
                frame.allow = 'autoplay; encrypted-media; picture-in-picture';
                frame.allowFullscreen = true;
                const keepFocus = manual || document.activeElement === cover;
                cover.replaceWith(frame);
                if (keepFocus) frame.focus({ preventScroll: true });

                const soundButton = document.createElement('button');
                soundButton.type = 'button';
                soundButton.className = 'landing-video-sound';
                soundButton.textContent = '▶ সাউন্ডসহ ভিডিও চালান';
                soundButton.hidden = true;
                frame.after(soundButton);

                const connectPlayer = () => {
                    if (!frame.isConnected || !window.YT?.Player) return;
                    let ready = false;
                    let blocked = false;
                    const showSoundButton = () => { soundButton.hidden = !(ready && blocked); };
                    new window.YT.Player(frame, {
                        events: {
                            onReady({ target }) {
                                ready = true;
                                soundButton.addEventListener('click', () => {
                                    target.unMute();
                                    target.playVideo();
                                });
                                showSoundButton();
                                // The iframe can attempt autoplay before this listener connects.
                                if (!blocked && [-1, window.YT.PlayerState.CUED].includes(target.getPlayerState())) target.playVideo();
                            },
                            onAutoplayBlocked() {
                                blocked = true;
                                showSoundButton();
                            },
                            onStateChange({ data }) {
                                if (data !== window.YT.PlayerState.PLAYING) return;
                                blocked = false;
                                if (document.activeElement === soundButton) frame.focus({ preventScroll: true });
                                soundButton.hidden = true;
                            },
                        },
                    });
                };

                if (window.YT?.Player) {
                    connectPlayer();
                } else {
                    const previousReady = window.onYouTubeIframeAPIReady;
                    window.onYouTubeIframeAPIReady = () => {
                        connectPlayer();
                        if (typeof previousReady === 'function') previousReady();
                    };
                    // If the helper is blocked, YouTube's own controls still work.
                    const api = document.createElement('script');
                    api.src = 'https://www.youtube.com/iframe_api';
                    api.async = true;
                    document.head.append(api);
                }
            };

            function observeVideo() {
                if (!observer) return;
                observer.disconnect();
                if (document.visibilityState === 'visible') observer.observe(cover);
            }

            cover.addEventListener('click', (event) => {
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                play(true);
            });

            if ('IntersectionObserver' in window) {
                // YouTube permits autoplay only when more than half the player is visible.
                observer = new IntersectionObserver(([entry]) => {
                    if (entry?.intersectionRatio >= 0.51 && document.visibilityState === 'visible') play(false);
                }, { threshold: 0.51 });
                document.addEventListener('visibilitychange', observeVideo);
                observeVideo();
            }
        }
    }
