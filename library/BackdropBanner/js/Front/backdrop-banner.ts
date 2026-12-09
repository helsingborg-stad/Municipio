import BackgroundImage from './background-image';
import NavigationItem from './navigation-item';
import BackdropBannerSlider from './slider';

const NO_HOVER_CLASS = 'no-hover';

document.querySelectorAll<HTMLElement>('[data-js-backdrop-banner]').forEach((backdropBanner) => {
    const navigationItems = backdropBanner.querySelectorAll<HTMLElement>('[data-js-backdrop-banner-navigation-item]');
    const backdropBannerImageFront = backdropBanner.querySelector<HTMLElement>('[data-js-backdrop-banner-image-front]');
    const backdropBannerImageBack = backdropBanner.querySelector<HTMLElement>('[data-js-backdrop-banner-image-back]');

    if (!backdropBannerImageFront || !backdropBannerImageBack) return;

    const resizeObserver = new ResizeObserver(entries => {
        for (let entry of entries) {
            if (entry.contentRect.width < 768) {
                backdropBanner.classList.add(NO_HOVER_CLASS);
            } else {
                backdropBanner.classList.remove(NO_HOVER_CLASS);
            }
        }
    });

    resizeObserver.observe(backdropBanner);

    const backgroundImage = new BackgroundImage(backdropBannerImageFront, backdropBannerImageBack);
    const navigationItemInstances = Array.from(navigationItems).map(
        navItem => new NavigationItem(navItem, backgroundImage, navigationItems)
    );
    const slider = new BackdropBannerSlider(backdropBanner, navigationItemInstances);

    navigationItems.forEach((navItem, index) => {
        navItem.addEventListener('mouseenter', () => {
            // Removes hover for mobile
            if (backdropBanner.classList.contains(NO_HOVER_CLASS)) {
                return;
            }

            navigationItemInstances[index].activate();
            slider.goTo(index);
        });
    });
});
