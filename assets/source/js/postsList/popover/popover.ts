import Config from "./config";

class Popover {
    private triggerTarget: string = 'data-js-post-list-popover-target'
    public constructor(private config: Config, private popover: any) {
    }
}

export default Popover;