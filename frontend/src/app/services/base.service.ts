import { HttpClient, HttpHeaders } from "@angular/common/http";
import { environment } from "../../environments/environment";
import { _KEYS } from "../core/constants/keys.constant";
import { TranslateService } from '@ngx-translate/core';
import { inject } from '@angular/core';


export abstract class BaseService {
    protected baseUrl = environment.apiUrl
    protected translateService = inject(TranslateService);

    constructor(protected http:HttpClient){}
    
    protected getHeaders():HttpHeaders{
        const token = localStorage.getItem(_KEYS.ACCESS_TOKEN);
        let headers = new HttpHeaders()
        .set('Accept','application/json')
        .set('accept-language', this.translateService.currentLang)
        if(token){
            headers = headers.set('Authorization',`Bearer ${token}`)
        }
        return headers;
    }
}