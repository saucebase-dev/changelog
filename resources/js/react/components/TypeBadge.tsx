import { Badge } from '@/components/ui/badge';

const VARIANTS = {
    new: 'default',
    improved: 'secondary',
    fixed: 'outline',
} as const satisfies Record<Modules.Changelog.Enums.EntryType, string>;

/** What kind of change an entry is, in the roadmap's label style. */
export function TypeBadge({
    type,
    label,
}: {
    type: Modules.Changelog.Enums.EntryType;
    label: string;
}) {
    return (
        <Badge variant={VARIANTS[type]} data-type={type} className="text-xs">
            {label}
        </Badge>
    );
}
