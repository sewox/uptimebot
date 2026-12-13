import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import EmptyState from '@/Components/ui/EmptyState';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import type { StatusPage } from '@/types';
import { Head, Link, router } from '@inertiajs/react';
import {
    Check,
    Copy,
    ExternalLink,
    Globe2,
    Lock,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';

interface StatusPagesIndexProps {
    statusPages: StatusPage[];
}

export default function StatusPagesIndex({ statusPages }: StatusPagesIndexProps) {
    const [copiedId, setCopiedId] = useState<number | null>(null);

    const copyLink = async (page: StatusPage) => {
        if (!page.public_url) {
            return;
        }

        await navigator.clipboard.writeText(page.public_url);
        setCopiedId(page.id);
        window.setTimeout(() => setCopiedId(null), 2000);
    };

    return (
        <AppLayout>
            <Head title={t('Durum Sayfaları')} />

            <PageHeader
                title={t('Durum Sayfaları')}
                description={t(
                    'Müşterilerine gösterebileceğin, markalı ve herkese açık durum sayfaları.',
                )}
                actions={
                    <Link href={route('status-pages.create')}>
                        <Button>
                            <Plus className="h-4 w-4" />
                            {t('Yeni Durum Sayfası')}
                        </Button>
                    </Link>
                }
            />

            {statusPages.length === 0 ? (
                <EmptyState
                    icon={Globe2}
                    title={t('Henüz durum sayfası yok')}
                    description={t(
                        'Seçtiğin monitörleri herkese açık, markalı bir sayfada yayınla.',
                    )}
                    action={
                        <Link href={route('status-pages.create')}>
                            <Button>
                                <Plus className="h-4 w-4" />
                                {t('Durum Sayfası Oluştur')}
                            </Button>
                        </Link>
                    }
                />
            ) : (
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {statusPages.map((page) => (
                        <Card key={page.id} className="flex flex-col">
                            <div className="flex items-start justify-between gap-3">
                                <div className="flex min-w-0 items-center gap-3">
                                    <span
                                        className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-white"
                                        style={{ backgroundColor: page.accent_color }}
                                    >
                                        <Globe2 className="h-5 w-5" />
                                    </span>
                                    <div className="min-w-0">
                                        <div className="truncate text-sm font-semibold text-slate-900">
                                            {page.name}
                                        </div>
                                        <div className="truncate font-mono text-[11px] text-slate-400">
                                            /status/{page.slug}
                                        </div>
                                        {page.custom_domain && (
                                            <div className="truncate font-mono text-[11px] text-slate-500">
                                                {page.custom_domain}
                                                {page.custom_domain_verified
                                                    ? ` · ${t('Doğrulandı')}`
                                                    : ` · ${t('Doğrulanmadı')}`}
                                            </div>
                                        )}
                                    </div>
                                </div>
                                <span className="flex shrink-0 flex-col items-end gap-1">
                                    <span
                                        className={`rounded-full px-2 py-0.5 text-[10px] font-medium ${
                                            page.is_published
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : 'bg-slate-100 text-slate-500'
                                        }`}
                                    >
                                        {page.is_published
                                            ? t('Yayında')
                                            : t('Taslak')}
                                    </span>
                                    {page.visibility === 'private' && (
                                        <span className="inline-flex items-center gap-1 rounded-full bg-slate-900 px-2 py-0.5 text-[10px] font-medium text-white">
                                            <Lock className="h-3 w-3" />
                                            {t('Özel sayfa')}
                                        </span>
                                    )}
                                    {page.visibility === 'password' && (
                                        <span className="inline-flex items-center gap-1 rounded-full bg-slate-900 px-2 py-0.5 text-[10px] font-medium text-white">
                                            <Lock className="h-3 w-3" />
                                            {t('Parola korumalı')}
                                        </span>
                                    )}
                                </span>
                            </div>

                            <p className="mt-3 line-clamp-2 min-h-[32px] text-xs leading-5 text-slate-500">
                                {page.headline ||
                                    page.description ||
                                    t('Açıklama yok.')}
                            </p>

                            <div className="mt-3 text-[11px] text-slate-400">
                                {t(':count monitör yayınlanıyor', {
                                    count: page.monitors_count ?? 0,
                                })}
                                {page.subscribers_count
                                    ? t(' · :count abone', {
                                          count: page.subscribers_count,
                                      })
                                    : ''}
                            </div>

                            <div className="mt-4 flex items-center gap-1 border-t border-slate-100 pt-3">
                                {page.public_url && (
                                    <>
                                        <a
                                            href={page.public_url}
                                            target="_blank"
                                            rel="noreferrer"
                                            className="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                                        >
                                            <ExternalLink className="h-3.5 w-3.5" />
                                            {t('Aç')}
                                        </a>
                                        <button
                                            type="button"
                                            onClick={() => copyLink(page)}
                                            className="inline-flex items-center gap-1 rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-slate-100 hover:text-slate-900"
                                        >
                                            {copiedId === page.id ? (
                                                <Check className="h-3.5 w-3.5 text-emerald-600" />
                                            ) : (
                                                <Copy className="h-3.5 w-3.5" />
                                            )}
                                            {copiedId === page.id
                                                ? t('Kopyalandı')
                                                : t('Bağlantıyı kopyala')}
                                        </button>
                                    </>
                                )}
                                <Link
                                    href={route('status-pages.edit', page.id)}
                                    className="ml-auto"
                                >
                                    <Button variant="ghost" size="sm">
                                        <Pencil className="h-3.5 w-3.5" />
                                    </Button>
                                </Link>
                                <Button
                                    variant="ghost"
                                    size="sm"
                                    className="text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                    onClick={() => {
                                        if (
                                            window.confirm(
                                                t(
                                                    ':name durum sayfası silinecek. Emin misin?',
                                                    { name: page.name },
                                                ),
                                            )
                                        ) {
                                            router.delete(
                                                route('status-pages.destroy', page.id),
                                                { preserveScroll: true },
                                            );
                                        }
                                    }}
                                >
                                    <Trash2 className="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        </Card>
                    ))}
                </div>
            )}
        </AppLayout>
    );
}
