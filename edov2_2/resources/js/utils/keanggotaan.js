import { positionAllowsLevel } from './jabatan';

export function unitAllowsAnggota(term) {
    return ['pk', 'pr'].includes(term?.unit_level);
}

export function positionsForTerm(positions, term) {
    if (!term) return [];

    return positions.filter((position) => (
        (!term.organization_code || position.organization_code === term.organization_code)
        && position.type !== 'Anggota'
        && positionAllowsLevel(position, term.unit_level)
    ));
}

export function memberPositionForTerm(positions, term) {
    if (!term) return null;

    return positions.find((position) => (
        position.organization_code === term.organization_code
        && position.type === 'Anggota'
        && positionAllowsLevel(position, term.unit_level)
    )) ?? null;
}

export function canUseMemberPosition(positions, term) {
    return unitAllowsAnggota(term) && memberPositionForTerm(positions, term) !== null;
}

export function initialPositionSelection(row, term, positions) {
    const position = row?.position_type_id
        ? positions.find((item) => (
            item.id === row.position_type_id
            && (!term?.organization_code || item.organization_code === term.organization_code)
            && positionAllowsLevel(item, term?.unit_level)
        )) ?? null
        : null;
    const allowed = position !== null
        && (position.type !== 'Anggota' || unitAllowsAnggota(term));

    return {
        positionTypeId: allowed ? position.id : '',
        isAnggota: allowed && position.type === 'Anggota',
    };
}
