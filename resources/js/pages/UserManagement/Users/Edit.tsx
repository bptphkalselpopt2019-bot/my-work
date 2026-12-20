import { UserForm } from '@/components/forms/UserForm';
import type { SimpleUser, UserAuthorizationData } from '@/types';

export default function UsersEdit(props: {
    user: SimpleUser;
    accessModules: Record<string, string>;
    rbac?: UserAuthorizationData;
}) {
    return (
        <UserForm
            user={props.user}
            accessModules={props.accessModules}
            rbac={props.rbac}
        />
    );
}
