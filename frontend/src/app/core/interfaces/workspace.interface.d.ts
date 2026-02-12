interface IWorkspace {
    id:number;
    name:string;
    slug:string;
    description:string | null;
    created_at:Date;
    updated_at:Date;
    has_users: boolean;
}
interface IWorkspaceResponse {
    data:IWorkspace[],
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    message:string;
}
interface IWorkspaceResponsePOST{
    message: string;
      data: IWorkspace;
      meta?: IMeta
}
interface IMeta {
  total:number
}