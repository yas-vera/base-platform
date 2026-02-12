import { Injectable } from '@angular/core';
import { BaseService } from './base.service';
import { HttpClient } from '@angular/common/http';
import { Observable } from 'rxjs';

interface LiveInit {
  id: string;
  url: string;
}

export interface LiveConfig {
  encoding: string;
  sample_rate: number;
  bit_depth: number;
  channels: number;

  /** Opcionalmente pide partial, finales, ack y eventos de voz */
  messages_config?: {
    receive_partial_transcripts?: boolean;
    receive_final_transcripts?: boolean;
    receive_speech_events?: boolean;
    receive_acknowledgments?: boolean;
  };
}


@Injectable({ providedIn: 'root' })
export class TranscriptionService extends BaseService {
  private readonly endpoint = `${this.baseUrl}/transcriptions`;

  constructor(http: HttpClient) {
    super(http);
  }

  startLive(config: LiveConfig): Observable<LiveInit> {
    const url = `${this.endpoint}/live-init`;
    return this.http.post<LiveInit>(url, config, {
      headers: this.getHeaders().set('Content-Type', 'application/json'),
    });
  }
}
