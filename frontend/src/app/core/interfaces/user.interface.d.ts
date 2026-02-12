interface IUser{
    id:number;
    name:string;
    email:string;
    roles:IRole[],
    permissions:IPermissions[],
    permissions_all:string[],
    must_change_password?:boolean,
    data:[],
    workspace_id?: number,
    workspace_name?: string
}

interface IProfile {
  name:string;
  email:string;
}


interface IUsersPayload {
  data: IUser; 
  message: string;
  meta?: IMeta
}
interface IMeta {
  total:number
}
interface IApiResponse {
  data: IUser[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  message: string;
}