interface IPermissions{
    id:number;
    name:string;
    guard_name:string;
    workspace_id:number;
    created_at:Date;
    updated_at:Date;
    is_in_use: boolean;
}
interface IPermissionsResponse {
    data:IPermissions[],
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    message:string;
}