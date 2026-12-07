export function formatDate(iso: string | null): string {
    if (!iso) {
        return "—";
    }

    return new Date(`${iso}T00:00:00`).toLocaleDateString("fr-BE");
}

export function formatHours(hours: number): string {
    return `${hours.toLocaleString("fr-BE")} h`;
}
