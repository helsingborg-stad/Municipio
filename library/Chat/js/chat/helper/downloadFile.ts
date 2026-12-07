/**
 * Saves a file in the browser under the given name. The object URL is revoked on the next task,
 * since some browsers start the download only after the click has been handled.
 */
export function downloadFile(file: Blob, fileName: string): void {
    const url = URL.createObjectURL(file);
    const link = document.createElement("a");

    link.href = url;
    link.download = fileName;
    link.style.display = "none";
    document.body.appendChild(link);
    link.click();
    link.remove();

    setTimeout(() => URL.revokeObjectURL(url), 0);
}
