import { AlertTriangle } from 'lucide-react';
import {
    MasterDataHistory,
    MasterDataLayout,
    MasterDataStats,
    type MasterDataStatsData,
} from '@/components/master-data';
import { SectionCard } from '@/components/shared';

type Props = {
    masterStats: MasterDataStatsData;
};

export default function MasterDatabaseIndex({ masterStats }: Props) {
    return (
        <MasterDataLayout
            title="Dashboard Master Data"
            description="Ringkasan data master yang dipakai lintas modul, berasal langsung dari backend."
        >
            <MasterDataStats
                summary={masterStats.summary}
                resources={masterStats.resources}
                recentDays={masterStats.recentDays}
                recentChanges={masterStats.recentActivity.length}
            />

            <MasterDataHistory
                items={masterStats.recentActivity}
                auditHref={masterStats.auditHref}
            />

            <SectionCard
                title="Cakupan implementasi"
                subtitle="Status operasional item Master Data pasca-integrasi referensi"
                icon={<AlertTriangle className="size-4" />}
            >
                <ul className="space-y-2 text-sm text-muted-foreground">
                    <li>
                        <span className="font-medium text-foreground">
                            Unit Kerja
                        </span>{' '}
                        tersedia sebagai master administratif tetapi belum
                        operasional: tidak ada transaksi yang memakai
                        <code className="mx-1">work_unit_id</code>, dan unit aset
                        Brigade memakai kode inventaris tersendiri.
                    </li>
                    <li>
                        <span className="font-medium text-foreground">
                            Satuan Pengukuran
                        </span>{' '}
                        aktif sebagai master referensi. Data lama tetap memakai
                        teks historisnya; transaksi baru bertahap dihubungkan
                        melalui kode satuan kanonik.
                    </li>
                    <li>
                        Item dengan penanda{' '}
                        <span className="font-medium">Legacy</span> memakai
                        halaman dan API existing; item berpenanda{' '}
                        <span className="font-medium">API</span> memakai JSON
                        API Master Data 9.8B.
                    </li>
                </ul>
            </SectionCard>
        </MasterDataLayout>
    );
}
