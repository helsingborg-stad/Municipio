import {dirname, resolve} from 'node:path'
import util from 'node:util'
import fs from 'node:fs'
const execFile = util.promisify(require('node:child_process').execFile)

export type IComponentData = {}

interface IComponentRenderer {
    scriptPath: string
    componentClass: string
    view: string
    data: IComponentData
    render(): Promise<HTMLElement>
}

export class ComponentRenderer implements IComponentRenderer {
    
    scriptPath: string
    componentClass: string
    view: string
    data: IComponentData

    constructor(scriptPath:string, componentClass: string, view: string, data: IComponentData) {
        this.scriptPath = scriptPath
        this.componentClass = componentClass
        this.view = view
        this.data = data
    }

    async render(): Promise<HTMLElement> {
        const [command, ...args] = this.buildCommandArgs()
        const { stdout } = await execFile( command, args )
        return this.getComponentHTMLElement(stdout)
    }

    buildCommandArgs():string[] {
        const scriptPath = this.getScriptPath()
        // Arguments are passed straight to php (no shell), so paths and data cannot inject commands.
        return ['php', scriptPath, this.componentClass, this.view, JSON.stringify(this.data)]
    }

    getComponentHTMLElement(componentHTML:string):HTMLElement {
        const div = document.createElement('div');
        div.innerHTML = componentHTML;
        return div
    }

    getScriptPath():string {
        if (!fs.existsSync(this.scriptPath)) {
            throw new Error(`Script file "${this.scriptPath}" could not be found.`)
        }       

        return this.scriptPath
    }
}

export async function renderComponent(componentClass:IComponentRenderer['componentClass'], view:IComponentRenderer['view'], data:IComponentRenderer['data']):Promise<HTMLElement> {
    const scriptFileName = 'cli.php'
    const rootDir = resolve(__dirname, '../../..') // go up 3 levels
    const scriptPath = resolve(rootDir, scriptFileName);
    return await new ComponentRenderer(scriptPath, componentClass, view, data).render()
}