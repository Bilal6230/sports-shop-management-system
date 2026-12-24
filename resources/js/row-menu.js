/**
 * The "…" menu on a table row (see components/ui/row-menu.blade.php).
 *
 * The menu is drawn on top of the page instead of inside the table, because a
 * table's scroll area would cut it off on the last rows.
 */
const GAP = 4;

export default function rowMenu() {
    return {
        open: false,
        position: '',

        toggle() {
            this.open ? this.close() : this.show();
        },

        show() {
            this.open = true;
            this.$nextTick(() => {
                this.place();
                this.$refs.menu.querySelector('button')?.focus({ preventScroll: true });
            });
        },

        close() {
            this.open = false;
        },

        // Below the button, or above it when there isn't enough room below.
        place() {
            const button = this.$refs.button.getBoundingClientRect();
            const height = this.$refs.menu.offsetHeight;
            const below = button.bottom + GAP;
            const top = below + height <= window.innerHeight - GAP ? below : Math.max(GAP, button.top - GAP - height);
            this.position = `top: ${top}px; right: ${document.documentElement.clientWidth - button.right}px`;
        },

        onEscape() {
            if (!this.open) return;
            this.close();
            this.$refs.button.focus();
        },

        // The button is left out of both checks below, because it closes the menu itself.
        onClickOutside(event) {
            if (!this.$refs.button.contains(event.target)) this.close();
        },

        onFocusOut(event) {
            const next = event.relatedTarget;
            if (next && !this.$refs.menu.contains(next) && !this.$refs.button.contains(next)) this.close();
        },
    };
}
