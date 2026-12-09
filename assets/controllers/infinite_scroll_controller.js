import { Controller } from '@hotwired/stimulus';
import { getComponent } from '@symfony/ux-live-component';

// Sentinelle sous la grille de LinkList, rendue tant qu'il reste des cartes : à son approche, le composant charge le lot suivant.
// Le morphing garde la sentinelle d'un rendu à l'autre, et l'observateur ne signale qu'un changement d'état :
// elle est observée de nouveau après chaque lot, pour enchaîner le suivant si elle est encore visible.
export default class extends Controller {
    async connect() {
        this.observer = new IntersectionObserver(([entry]) => entry.isIntersecting && this.more(), { rootMargin: '600px 0px' });
        this.component = await getComponent(this.element.closest('[data-live-name-value="LinkList"]'));
        this.observer.observe(this.element);
    }

    disconnect() {
        this.observer.disconnect();
    }

    async more() {
        if (this.loading) {
            return;
        }
        this.loading = true;
        try {
            await this.component.action('more');
        } finally {
            this.loading = false;
            // Après le dernier lot, la sentinelle a disparu du rendu : plus rien à observer.
            if (this.element.isConnected) {
                this.observer.unobserve(this.element);
                this.observer.observe(this.element);
            }
        }
    }
}
