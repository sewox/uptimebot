import AppLayout from '@/Layouts/AppLayout';
import Button from '@/Components/ui/Button';
import Card from '@/Components/ui/Card';
import EmptyState from '@/Components/ui/EmptyState';
import Field from '@/Components/ui/Field';
import Modal from '@/Components/ui/Modal';
import PageHeader from '@/Components/ui/PageHeader';
import { t } from '@/lib/i18n';
import { formatUptime } from '@/lib/utils';
import type { Project } from '@/types';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Activity,
    FolderKanban,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEventHandler } from 'react';

interface ProjectsIndexProps {
    projects: Project[];
}

const colorOptions = [
    '#6366f1',
    '#0ea5e9',
    '#10b981',
    '#f59e0b',
    '#ef4444',
    '#8b5cf6',
    '#ec4899',
    '#64748b',
];

export default function ProjectsIndex({ projects }: ProjectsIndexProps) {
    const [showModal, setShowModal] = useState(false);
    const [editing, setEditing] = useState<Project | null>(null);

    const { data, setData, post, put, processing, errors, reset } = useForm({
        name: '',
        description: '',
        color: colorOptions[0],
    });

    const openCreate = () => {
        setEditing(null);
        reset();
        setData('color', colorOptions[0]);
        setShowModal(true);
    };

    const openEdit = (project: Project) => {
        setEditing(project);
        setData({
            name: project.name,
            description: project.description ?? '',
            color: project.color,
        });
        setShowModal(true);
    };

    const submit: FormEventHandler = (event) => {
        event.preventDefault();

        if (editing) {
            put(route('projects.update', editing.id), {
                preserveScroll: true,
                onSuccess: () => setShowModal(false),
            });
        } else {
            post(route('projects.store'), {
                preserveScroll: true,
                onSuccess: () => {
                    setShowModal(false);
                    reset();
                },
            });
        }
    };

    return (
        <AppLayout>
            <Head title={t('Projeler')} />

            <PageHeader
                title={t('Projeler')}
                description={t('Monitörlerini mantıksal gruplara ayır. Her proje kendi durum sayfasına sahip olabilir.')}
                actions={
                    <Button onClick={openCreate}>
                        <Plus className="h-4 w-4" />
                        {t('Yeni Proje')}
                    </Button>
                }
            />

            {projects.length === 0 ? (
                <EmptyState
                    icon={FolderKanban}
                    title={t('Henüz proje yok')}
                    description={t('İlk projeni oluştur, ardından monitör eklemeye başla.')}
                    action={
                        <Button onClick={openCreate}>
                            <Plus className="h-4 w-4" />
                            {t('Proje Oluştur')}
                        </Button>
                    }
                />
            ) : (
                <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    {projects.map((project) => (
                        <Card key={project.id} className="flex flex-col">
                            <div className="flex items-start justify-between gap-3">
                                <div className="flex min-w-0 items-center gap-3">
                                    <span
                                        className="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-sm font-semibold text-white"
                                        style={{ backgroundColor: project.color }}
                                    >
                                        {project.name.charAt(0).toUpperCase()}
                                    </span>
                                    <div className="min-w-0">
                                        <Link
                                            href={route('projects.show', project.id)}
                                            className="block truncate text-sm font-semibold text-slate-900 hover:underline"
                                        >
                                            {project.name}
                                        </Link>
                                        <div className="truncate text-[11px] text-slate-400">
                                            {t(':count monitör', { count: project.monitors_count ?? 0 })}
                                        </div>
                                    </div>
                                </div>

                                <div className="flex items-center gap-1">
                                    <button
                                        type="button"
                                        onClick={() => openEdit(project)}
                                        className="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700"
                                        title={t('Düzenle')}
                                    >
                                        <Pencil className="h-3.5 w-3.5" />
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (
                                                window.confirm(
                                                    t(':name projesi ve bağlı tüm monitörler silinecek. Emin misin?', {
                                                        name: project.name,
                                                    }),
                                                )
                                            ) {
                                                router.delete(
                                                    route('projects.destroy', project.id),
                                                    { preserveScroll: true },
                                                );
                                            }
                                        }}
                                        className="rounded-lg p-1.5 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        title={t('Sil')}
                                    >
                                        <Trash2 className="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>

                            <p className="mt-3 line-clamp-2 min-h-[32px] text-xs leading-5 text-slate-500">
                                {project.description || t('Açıklama eklenmemiş.')}
                            </p>

                            <div className="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-slate-50 p-3 text-center">
                                <div>
                                    <div className="text-[10px] uppercase tracking-wide text-slate-400">
                                        {t('Monitör')}
                                    </div>
                                    <div className="text-sm font-semibold text-slate-800">
                                        {project.monitors_count ?? 0}
                                    </div>
                                </div>
                                <div>
                                    <div className="text-[10px] uppercase tracking-wide text-slate-400">
                                        {t('Kesinti')}
                                    </div>
                                    <div
                                        className={`text-sm font-semibold ${
                                            (project.down_count ?? 0) > 0
                                                ? 'text-rose-600'
                                                : 'text-slate-800'
                                        }`}
                                    >
                                        {project.down_count ?? 0}
                                    </div>
                                </div>
                                <div>
                                    <div className="text-[10px] uppercase tracking-wide text-slate-400">
                                        {t('30g uptime')}
                                    </div>
                                    <div className="text-sm font-semibold text-slate-800">
                                        {formatUptime(project.uptime_30d)}
                                    </div>
                                </div>
                            </div>

                            <Link
                                href={route('projects.show', project.id)}
                                className="mt-4 inline-flex items-center gap-1.5 text-xs font-medium text-slate-600 transition hover:text-slate-900"
                            >
                                <Activity className="h-3.5 w-3.5" />
                                {t('Monitörleri görüntüle')}
                            </Link>
                        </Card>
                    ))}
                </div>
            )}

            <Modal
                show={showModal}
                onClose={() => setShowModal(false)}
                title={editing ? t('Projeyi düzenle') : t('Yeni proje')}
                description={t('Proje adı ve rengi panolarda ve durum sayfalarında kullanılır.')}
            >
                <form onSubmit={submit} className="space-y-4">
                    <Field label={t('Proje adı')} htmlFor="project-name" error={errors.name}>
                        <input
                            id="project-name"
                            type="text"
                            value={data.name}
                            onChange={(event) => setData('name', event.target.value)}
                            placeholder={t('Örn. EchoMind')}
                            className="w-full"
                            autoFocus
                        />
                    </Field>

                    <Field
                        label={t('Açıklama')}
                        htmlFor="project-description"
                        error={errors.description}
                    >
                        <textarea
                            id="project-description"
                            value={data.description}
                            onChange={(event) =>
                                setData('description', event.target.value)
                            }
                            rows={3}
                            placeholder={t('Kısa bir açıklama (opsiyonel)')}
                            className="w-full"
                        />
                    </Field>

                    <Field label={t('Renk')} error={errors.color}>
                        <div className="flex flex-wrap items-center gap-2">
                            {colorOptions.map((color) => (
                                <button
                                    key={color}
                                    type="button"
                                    onClick={() => setData('color', color)}
                                    className={`h-8 w-8 rounded-full ring-2 ring-offset-2 transition ${
                                        data.color === color
                                            ? 'ring-slate-900'
                                            : 'ring-transparent'
                                    }`}
                                    style={{ backgroundColor: color }}
                                    aria-label={color}
                                />
                            ))}
                            <input
                                type="color"
                                value={data.color}
                                onChange={(event) => setData('color', event.target.value)}
                                className="h-8 w-10 cursor-pointer rounded border-0 bg-transparent p-0"
                            />
                        </div>
                    </Field>

                    <div className="flex justify-end gap-2 pt-2">
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={() => setShowModal(false)}
                        >
                            {t('Vazgeç')}
                        </Button>
                        <Button type="submit" loading={processing}>
                            {editing ? t('Kaydet') : t('Oluştur')}
                        </Button>
                    </div>
                </form>
            </Modal>
        </AppLayout>
    );
}
