/** A kind of change the visitor can filter by. */
export interface TypeOption {
    value: Modules.Changelog.Enums.EntryType;
    label: string;
}

export interface PaginatedEntries {
    data: Modules.Changelog.Data.EntryData[];
    current_page: number;
    /** The changelog's URL without the page number. */
    path: string;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
}
