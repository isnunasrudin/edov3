import { LEVELS } from '@/data/pimpinan';

const LEVEL_ORDER = ['PP', 'PW', 'PC', 'PCI', 'PAC', 'PK', 'PR'];

export const JABATAN_LEVEL_OPTIONS = LEVEL_ORDER.map((code) => ({
    value: code.toLowerCase(),
    code,
    label: LEVELS.find((level) => level.code === code)?.label ?? code,
}));

const VALID_LEVELS = JABATAN_LEVEL_OPTIONS.map((level) => level.value);

export function effectiveAllowedLevels(position) {
    const explicit = Array.isArray(position?.allowed_levels)
        ? position.allowed_levels.map((level) => String(level).toLowerCase()).filter((level) => VALID_LEVELS.includes(level))
        : [];
    const levels = [...new Set(explicit)];

    if (levels.length) return levels;
    if (position?.restricted_to_village_or_institution_units || position?.type === 'Anggota') {
        return ['pk', 'pr'];
    }

    return [];
}

export function positionAllowsLevel(position, level) {
    const current = String(level ?? '').toLowerCase();
    if (!current) return false;

    const allowed = effectiveAllowedLevels(position);

    return allowed.length === 0 || allowed.includes(current);
}

export function levelsLabel(levels) {
    if (!Array.isArray(levels) || levels.length === 0) return 'Semua level';

    return [...levels]
        .map((level) => String(level).toUpperCase())
        .sort((a, b) => LEVEL_ORDER.indexOf(a) - LEVEL_ORDER.indexOf(b))
        .join(', ');
}
