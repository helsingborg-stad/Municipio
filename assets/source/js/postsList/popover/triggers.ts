import Config from "./config";

type TriggerFilterPair = Record<string, { trigger: HTMLElement; filterItem: HTMLElement }>;
class Triggers {
    private popoverElement: HTMLElement;
    private triggerFilterPair: TriggerFilterPair = {};

    public constructor(
        private config: Config,
        private popover: any,
        private triggers: HTMLElement[]
    ) {
        this.popoverElement = this.popover.getPopoverData().popoverElement;
        this.triggerFilterPair = this.getTriggerFilterPair();
        this.setupTriggers();
    }
    private getTriggerFilterPair(): TriggerFilterPair {
        const triggerFilterPair: TriggerFilterPair = {};

        this.triggers.forEach(trigger => {
            const filterItemName = trigger.getAttribute(this.config.popoverFilterTarget);
            const filterItem = document.querySelector(`[${this.config.filterItemAttribute}="${filterItemName}"]`) as HTMLElement;

            if (!filterItem || !filterItemName) {
                this.handleMissingFilterItem(trigger, filterItemName); 
                return;
            }

            triggerFilterPair[filterItemName] = { trigger, filterItem };
        });

        return triggerFilterPair;
    }

    private setupTriggers(): void {
        for (const filterItemName in this.triggerFilterPair) {
            const { trigger, filterItem } = this.triggerFilterPair[filterItemName];

            trigger.addEventListener('click', () => {
                this.hideAllFilterItems();
                filterItem.style.display = 'block';
                this.popoverElement.togglePopover();
            });
        }
    }

    private hideAllFilterItems(): void {
        for (const filterItemName in this.triggerFilterPair) {
            const { filterItem } = this.triggerFilterPair[filterItemName];
            filterItem.style.display = 'none';
        }
    }

    private handleMissingFilterItem(trigger: HTMLElement, filterItemName: string | null): void {
        console.error(`Missing filter item for trigger: ${trigger}, filterItemName: ${filterItemName}`);
        trigger.style.display = 'none';
    }
}

export default Triggers;