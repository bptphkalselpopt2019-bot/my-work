import users from '@/routes/users';

/** Endpoint manajemen pengguna (route name `users.*`). */
export const userEndpoints = {
    list: users.index,
    create: users.create,
    store: users.store,
    edit: users.edit,
    update: users.update,
    destroy: users.destroy,
} as const;
