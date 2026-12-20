import { UserForm } from '@/components/forms/UserForm';

export default function UsersCreate(props: {
    accessModules: Record<string, string>;
}) {
    return <UserForm accessModules={props.accessModules} />;
}
