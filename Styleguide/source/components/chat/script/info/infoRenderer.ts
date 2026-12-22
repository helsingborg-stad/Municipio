import { scrollToBottom } from '../helper/scroll';

class InfoRenderer {
	constructor(
		private messageArea: HTMLElement,
		private container: HTMLElement,
	) {}

	public render(info: InfoInterface): void {
		this.messageArea.appendChild(info.getInfo());
		scrollToBottom(this.container);
	}
}

export default InfoRenderer;
