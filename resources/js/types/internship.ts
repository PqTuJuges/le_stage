export type Role = 'supervisor' | 'intern';

export type InternshipSummary = {
    id: number;
    companyName: string;
    startsOn: string;
    endsOn: string;
    agreementSigned: boolean;
    canLogHours: boolean;
};

export type JournalEntryRow = {
    id: number;
    workedOn: string;
    hours: number;
    location: string;
    locationLabel: string;
    tasks: string;
};

export type LocationOption = {
    value: string;
    label: string;
};

export type SupervisorStats = {
    interns: number;
    withoutInternship: number;
    pending: number;
    signed: number;
    totalHours: number;
};

export type InternStats = {
    entriesCount: number;
    totalHours: number;
    lastEntryOn: string | null;
};

export type InternshipRow = InternshipSummary & {
    internName: string;
    entriesCount: number;
    hours: number;
    lastEntryOn: string | null;
    signUrl: string | null;
};
