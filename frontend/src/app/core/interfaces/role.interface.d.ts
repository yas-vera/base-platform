interface IRole {
    id: number;
    name: string;
    guard_name: string;
    workspace_id: number;
    created_at: Date;
    updated_at: Date;
    permissions: string[];
    is_in_use: boolean
}
interface IRoleResponse {
    data: IRole[],
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    message: string;
}

interface IRoleWorkspacesResponse {
    data: IRoleDataWorkspaceResponse;
    message: string;
}
interface IRoleResponsePOST{
    message: string;
    data: IRole;
    meta?: IMeta
}
interface IMeta {
  total:number
}
interface IRoleDataWorkspaceResponse {
    roles: IRole[],
}